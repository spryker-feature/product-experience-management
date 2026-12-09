<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

use Elastica\Query;
use Elastica\Query\AbstractQuery;
use Elastica\Query\BoolQuery;
use Elastica\Query\ConstantScore;
use Elastica\Query\Ids;
use Elastica\Query\MultiMatch;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\SynchronizationDataTransfer;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\Store\StoreClientInterface;
use Spryker\Service\Synchronization\SynchronizationServiceInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapperInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Matcher\CustomerItemNumberSearchTextMatcherInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberCompanyUserFinderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Shared\ProductExperienceManagement\CustomerItemNumber\CustomerItemNumberSearchTextCompactor;

class CustomerItemNumberSearchQueryExpander implements CustomerItemNumberSearchQueryExpanderInterface
{
    protected const string PARAMETER_MUST = 'must';

    protected const string PARAMETER_QUERY = 'query';

    protected const string PARAMETER_NAME = '_name';

    protected const string SINGLE_SEARCH_QUERY_KEY = 'search-query';

    /**
     * The boosts are far above a full-text score, so the relevance sort shows the exact match first, then the prefix matches.
     */
    protected const float EXACT_MATCH_BOOST = 2000.0;

    protected const float PREFIX_MATCH_BOOST = 1000.0;

    /**
     * @uses \Spryker\Shared\ProductPageSearch\ProductPageSearchConstants::PRODUCT_ABSTRACT_RESOURCE_NAME
     */
    protected const string RESOURCE_NAME_PRODUCT_ABSTRACT = 'product_abstract';

    /**
     * @uses \Spryker\Shared\ProductPageSearch\ProductPageSearchConstants::PRODUCT_CONCRETE_RESOURCE_NAME
     */
    protected const string RESOURCE_NAME_PRODUCT_CONCRETE = 'product_concrete';

    public function __construct(
        protected readonly CustomerItemNumberCompanyUserFinderInterface $customerItemNumberCompanyUserFinder,
        protected readonly CustomerItemNumberOwnerResolverInterface $customerItemNumberOwnerResolver,
        protected readonly CustomerItemNumberSearchTextMatcherInterface $customerItemNumberSearchTextMatcher,
        protected readonly CustomerItemNumberMatchNameMapperInterface $customerItemNumberMatchNameMapper,
        protected readonly SynchronizationServiceInterface $synchronizationService,
        protected readonly StoreClientInterface $storeClient,
        protected readonly LocaleClientInterface $localeClient,
    ) {
    }

    /**
     * @param array<string, mixed> $requestParameters
     */
    public function expandQuery(QueryInterface $searchQuery, array $requestParameters = []): QueryInterface
    {
        return $this->expandQueries([static::SINGLE_SEARCH_QUERY_KEY => $searchQuery], $requestParameters)[static::SINGLE_SEARCH_QUERY_KEY];
    }

    /**
     * @param array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface> $searchQueries
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface>
     */
    public function expandQueries(array $searchQueries, array $requestParameters = []): array
    {
        $fullTextQueries = $this->getFullTextQueries($searchQueries);

        if ($fullTextQueries === []) {
            return $searchQueries;
        }

        $ownerKey = $this->findOwnerKey($requestParameters);

        if ($ownerKey === null) {
            return $searchQueries;
        }

        $customerItemNumberCollectionTransfers = $this->customerItemNumberSearchTextMatcher->findCustomerItemNumbersBySearchTexts(
            $ownerKey,
            array_map(static fn (array $fullTextQuery): string => $fullTextQuery[2], $fullTextQueries),
        );

        if ($customerItemNumberCollectionTransfers === []) {
            return $searchQueries;
        }

        $storeName = $this->storeClient->getCurrentStore()->getNameOrFail();
        $localeName = $this->localeClient->getCurrentLocale();

        foreach ($fullTextQueries as [$boolQuery, $multiMatchPosition, $searchText]) {
            $customerItemNumberCollectionTransfer = $customerItemNumberCollectionTransfers[$this->customerItemNumberSearchTextMatcher->normalizeSearchText($searchText)] ?? null;

            if ($customerItemNumberCollectionTransfer === null) {
                continue;
            }

            $this->replaceFullTextQuery($boolQuery, $multiMatchPosition, $searchText, $customerItemNumberCollectionTransfer, $storeName, $localeName);
        }

        return $searchQueries;
    }

    /**
     * @param array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface> $searchQueries
     *
     * @return list<array{0: \Elastica\Query\BoolQuery, 1: int|string, 2: string}> The bool query, the position of the full-text query in `must` and the search text.
     */
    protected function getFullTextQueries(array $searchQueries): array
    {
        $fullTextQueries = [];

        foreach ($searchQueries as $searchQuery) {
            $boolQuery = $this->findBoolQuery($searchQuery);
            $mustQueries = $boolQuery !== null && $boolQuery->hasParam(static::PARAMETER_MUST) ? (array)$boolQuery->getParam(static::PARAMETER_MUST) : [];
            $multiMatchPosition = $this->findMultiMatchPosition($mustQueries);

            if ($boolQuery === null || $multiMatchPosition === null) {
                continue;
            }

            $searchText = trim((string)$mustQueries[$multiMatchPosition]->getParam(static::PARAMETER_QUERY));

            if ($searchText === '') {
                continue;
            }

            $fullTextQueries[] = [$boolQuery, $multiMatchPosition, $searchText];
        }

        return $fullTextQueries;
    }

    protected function replaceFullTextQuery(
        BoolQuery $boolQuery,
        int|string $multiMatchPosition,
        string $searchText,
        CustomerItemNumberCollectionTransfer $customerItemNumberCollectionTransfer,
        string $storeName,
        string $localeName,
    ): void {
        $mustQueries = (array)$boolQuery->getParam(static::PARAMETER_MUST);
        // Only the full-text clause is replaced: filters, facets, sorting and pagination are other clauses and stay as they are.
        $mustQueries[$multiMatchPosition] = $this->createFullTextOrCustomerItemNumberQuery(
            $mustQueries[$multiMatchPosition],
            $customerItemNumberCollectionTransfer,
            $searchText,
            $storeName,
            $localeName,
        );
        $boolQuery->setParam(static::PARAMETER_MUST, $mustQueries);
    }

    protected function findBoolQuery(QueryInterface $searchQuery): ?BoolQuery
    {
        $query = $searchQuery->getSearchQuery();

        if (!$query instanceof Query || !$query->hasParam(static::PARAMETER_QUERY)) {
            return null;
        }

        $boolQuery = $query->getQuery();

        return $boolQuery instanceof BoolQuery ? $boolQuery : null;
    }

    /**
     * @param array<mixed> $mustQueries
     */
    protected function findMultiMatchPosition(array $mustQueries): int|string|null
    {
        foreach ($mustQueries as $position => $mustQuery) {
            if ($mustQuery instanceof MultiMatch) {
                return $position;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $requestParameters
     */
    protected function findOwnerKey(array $requestParameters): ?string
    {
        $companyUserTransfer = $this->customerItemNumberCompanyUserFinder->findCompanyUser($requestParameters);

        if ($companyUserTransfer === null) {
            return null;
        }

        return $this->customerItemNumberOwnerResolver->findOwnerKey($companyUserTransfer);
    }

    protected function createFullTextOrCustomerItemNumberQuery(
        MultiMatch $multiMatchQuery,
        CustomerItemNumberCollectionTransfer $customerItemNumberCollectionTransfer,
        string $searchText,
        string $storeName,
        string $localeName,
    ): BoolQuery {
        $fullTextOrCustomerItemNumberQuery = (new BoolQuery())
            ->addShould($multiMatchQuery)
            ->setMinimumShouldMatch(1);

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $fullTextOrCustomerItemNumberQuery->addShould(
                $this->createCustomerItemNumberQuery($customerItemNumberTransfer, $searchText, $storeName, $localeName),
            );
        }

        return $fullTextOrCustomerItemNumberQuery;
    }

    protected function createCustomerItemNumberQuery(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        string $searchText,
        string $storeName,
        string $localeName,
    ): AbstractQuery {
        $compactSearchText = CustomerItemNumberSearchTextCompactor::compact($searchText);
        $isExactMatch = CustomerItemNumberSearchTextCompactor::compact($customerItemNumberTransfer->getItemNumberOrFail()) === $compactSearchText;
        $pageDocumentIds = [
            $this->generatePageDocumentId(static::RESOURCE_NAME_PRODUCT_ABSTRACT, $storeName, $localeName, $customerItemNumberTransfer->getIdProductAbstractOrFail()),
            $this->generatePageDocumentId(static::RESOURCE_NAME_PRODUCT_CONCRETE, $storeName, $localeName, $customerItemNumberTransfer->getIdProductConcreteOrFail()),
        ];

        return (new ConstantScore(new Ids($pageDocumentIds)))
            ->setBoost($isExactMatch ? static::EXACT_MATCH_BOOST : static::PREFIX_MATCH_BOOST)
            ->setParam(
                static::PARAMETER_NAME,
                $this->customerItemNumberMatchNameMapper->mapCustomerItemNumberTransferToMatchName($customerItemNumberTransfer, CustomerItemNumberSearchTextCompactor::calculateMatchedLength($customerItemNumberTransfer->getItemNumberOrFail(), $compactSearchText)),
            );
    }

    protected function generatePageDocumentId(string $resourceName, string $storeName, string $localeName, int $idProduct): string
    {
        return $this->synchronizationService
            ->getStorageKeyBuilder($resourceName)
            ->generateKey(
                (new SynchronizationDataTransfer())
                    ->setStore($storeName)
                    ->setLocale($localeName)
                    ->setReference((string)$idProduct),
            );
    }
}
