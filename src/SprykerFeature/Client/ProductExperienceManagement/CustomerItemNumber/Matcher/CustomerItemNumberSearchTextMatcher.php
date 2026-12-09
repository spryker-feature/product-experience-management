<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Matcher;

use ArrayObject;
use Elastica\Exception\ExceptionInterface;
use Elastica\ResultSet;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchElasticsearch\Exception\SearchResponseException;
use Spryker\Shared\Log\LoggerTrait;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberSearchDocumentMapperInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Query\CustomerItemNumberSearchTextQuery;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberOwnerFlagReaderInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Shared\ProductExperienceManagement\CustomerItemNumber\CustomerItemNumberSearchTextCompactor;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

class CustomerItemNumberSearchTextMatcher implements CustomerItemNumberSearchTextMatcherInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_SEARCH_FAILED = 'The customer item number search failed. The search runs without customer item numbers.';

    protected const string SEARCH_QUERY_KEY_PATTERN = 'customer-item-number-%d';

    public function __construct(
        protected readonly CustomerItemNumberOwnerFlagReaderInterface $customerItemNumberOwnerFlagReader,
        protected readonly SearchClientInterface $searchClient,
        protected readonly CustomerItemNumberSearchDocumentMapperInterface $customerItemNumberSearchDocumentMapper,
        protected readonly ProductExperienceManagementConfig $productExperienceManagementConfig,
    ) {
    }

    /**
     * @param list<string> $searchTexts
     *
     * @return array<string, \Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer>
     */
    public function findCustomerItemNumbersBySearchTexts(string $ownerKey, array $searchTexts): array
    {
        $normalizedSearchTexts = $this->getSearchableTexts($searchTexts);

        if ($normalizedSearchTexts === [] || !$this->customerItemNumberOwnerFlagReader->hasOwnerFlag($ownerKey)) {
            return [];
        }

        $searchQueries = [];
        $normalizedSearchTextsBySearchQueryKey = [];

        foreach ($normalizedSearchTexts as $position => $normalizedSearchText) {
            $searchQueryKey = sprintf(static::SEARCH_QUERY_KEY_PATTERN, $position);
            $searchQueries[$searchQueryKey] = $this->createSearchTextQuery($ownerKey, $normalizedSearchText);
            $normalizedSearchTextsBySearchQueryKey[$searchQueryKey] = $normalizedSearchText;
        }

        try {
            // One request for all texts of a multi-search (image-to-cart sends one text per detected product).
            $resultSets = $this->searchClient->multiSearch($searchQueries, []);
        } catch (ExceptionInterface | SearchResponseException $exception) {
            // The catalog must keep working when the customer item number index fails, so the search runs without the boost.
            $this->getLogger()->error(static::LOG_MESSAGE_SEARCH_FAILED, ['exception' => $exception]);

            return [];
        }

        return $this->mapResultSetsToCustomerItemNumberCollectionTransfers($resultSets, $normalizedSearchTextsBySearchQueryKey, $ownerKey);
    }

    public function normalizeSearchText(string $searchText): string
    {
        return mb_strtolower(trim($searchText));
    }

    /**
     * @param list<string> $searchTexts
     *
     * @return list<string>
     */
    protected function getSearchableTexts(array $searchTexts): array
    {
        $normalizedSearchTexts = [];

        foreach ($searchTexts as $searchText) {
            $normalizedSearchText = $this->normalizeSearchText($searchText);

            // A text longer than an item number can never match, so it costs no request.
            // A text without a letter or digit (only separators) has nothing to compare.
            if (
                CustomerItemNumberSearchTextCompactor::compact($normalizedSearchText) === ''
                || mb_strlen($normalizedSearchText) > SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH
            ) {
                continue;
            }

            $normalizedSearchTexts[$normalizedSearchText] = $normalizedSearchText;
        }

        return array_values($normalizedSearchTexts);
    }

    protected function createSearchTextQuery(string $ownerKey, string $normalizedSearchText): CustomerItemNumberSearchTextQuery
    {
        $compactSearchText = CustomerItemNumberSearchTextCompactor::compact($normalizedSearchText);
        $isPrefixMatchEnabled = mb_strlen($compactSearchText) >= max(1, $this->productExperienceManagementConfig->getCustomerItemNumberSearchPrefixMinLength());

        return new CustomerItemNumberSearchTextQuery(
            sprintf('%s%s%s', $ownerKey, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR, $compactSearchText),
            $isPrefixMatchEnabled ? $this->getPrefixMatchLimit() + 1 : 1,
            $isPrefixMatchEnabled,
        );
    }

    /**
     * @param array<string, mixed> $resultSets
     * @param array<string, string> $normalizedSearchTextsBySearchQueryKey
     *
     * @return array<string, \Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer>
     */
    protected function mapResultSetsToCustomerItemNumberCollectionTransfers(
        array $resultSets,
        array $normalizedSearchTextsBySearchQueryKey,
        string $ownerKey,
    ): array {
        $customerItemNumberCollectionTransfers = [];

        foreach ($normalizedSearchTextsBySearchQueryKey as $searchQueryKey => $normalizedSearchText) {
            $resultSet = $resultSets[$searchQueryKey] ?? null;

            if (!$resultSet instanceof ResultSet) {
                continue;
            }

            $customerItemNumberCollectionTransfer = $this->mapResultSetToCustomerItemNumberCollectionTransfer($resultSet, $normalizedSearchText, $ownerKey);

            if ($customerItemNumberCollectionTransfer->getCustomerItemNumbers()->count() > 0) {
                $customerItemNumberCollectionTransfers[$normalizedSearchText] = $customerItemNumberCollectionTransfer;
            }
        }

        return $customerItemNumberCollectionTransfers;
    }

    protected function mapResultSetToCustomerItemNumberCollectionTransfer(
        ResultSet $resultSet,
        string $normalizedSearchText,
        string $ownerKey,
    ): CustomerItemNumberCollectionTransfer {
        $exactMatchTransfers = [];
        $prefixMatchTransfers = [];
        $compactSearchText = CustomerItemNumberSearchTextCompactor::compact($normalizedSearchText);

        foreach ($resultSet->getResults() as $result) {
            $customerItemNumberTransfer = $this->customerItemNumberSearchDocumentMapper
                ->mapSearchDocumentSourceToCustomerItemNumberTransfer($result->getSource(), new CustomerItemNumberTransfer());

            if ($customerItemNumberTransfer->getOwnerKey() !== $ownerKey) {
                continue;
            }

            if (CustomerItemNumberSearchTextCompactor::compact($customerItemNumberTransfer->getItemNumberOrFail()) === $compactSearchText) {
                $exactMatchTransfers[] = $customerItemNumberTransfer;

                continue;
            }

            $prefixMatchTransfers[] = $customerItemNumberTransfer;
        }

        // The request asks for one hit more than the prefix limit to make room for the exact match; without one, the extra prefix match is dropped.
        $customerItemNumberTransfers = [...$exactMatchTransfers, ...array_slice($prefixMatchTransfers, 0, $this->getPrefixMatchLimit())];

        return (new CustomerItemNumberCollectionTransfer())->setCustomerItemNumbers(new ArrayObject($customerItemNumberTransfers));
    }

    protected function getPrefixMatchLimit(): int
    {
        return max(1, $this->productExperienceManagementConfig->getCustomerItemNumberSearchPrefixMatchLimit());
    }
}
