<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader;

use Elastica\Exception\ExceptionInterface;
use Elastica\ResultSet;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchElasticsearch\Exception\SearchResponseException;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Shared\Log\LoggerTrait;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\KeyGenerator\CustomerItemNumberKeyGeneratorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberSearchDocumentMapperInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Query\CustomerItemNumberIdsQuery;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Query\CustomerItemNumberOwnerNumbersQuery;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberReader implements CustomerItemNumberReaderInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_SEARCH_FAILED = 'The customer item number read failed. The result has no customer item numbers.';

    public function __construct(
        protected readonly CustomerItemNumberOwnerResolverInterface $customerItemNumberOwnerResolver,
        protected readonly CustomerItemNumberOwnerFlagReaderInterface $customerItemNumberOwnerFlagReader,
        protected readonly CustomerItemNumberKeyGeneratorInterface $customerItemNumberKeyGenerator,
        protected readonly SearchClientInterface $searchClient,
        protected readonly CustomerItemNumberSearchDocumentMapperInterface $customerItemNumberSearchDocumentMapper,
    ) {
    }

    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
    ): CustomerItemNumberCollectionTransfer {
        $customerItemNumberCollectionTransfer = new CustomerItemNumberCollectionTransfer();
        $customerItemNumberConditionsTransfer = $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditions();
        $productConcreteIds = array_values(array_unique($customerItemNumberConditionsTransfer?->getProductConcreteIds() ?? []));
        $itemNumbers = $customerItemNumberConditionsTransfer?->getItemNumbers() ?? [];
        $normalizedItemNumbers = $this->normalizeItemNumbers($itemNumbers);

        // An item number condition without a searchable item number can match nothing.
        if (!$this->hasSearchableCondition($productConcreteIds, $itemNumbers, $normalizedItemNumbers)) {
            return $customerItemNumberCollectionTransfer;
        }

        $ownerKey = $this->findOwnerKeyWithItemNumbers($customerItemNumberConditionsTransfer);

        if ($ownerKey === null) {
            return $customerItemNumberCollectionTransfer;
        }

        try {
            $resultSet = $this->searchClient->search($this->createSearchQuery(
                $ownerKey,
                $productConcreteIds,
                $normalizedItemNumbers,
                $customerItemNumberConditionsTransfer?->getStoreName() ?: null,
            ));
        } catch (ExceptionInterface | SearchResponseException $exception) {
            // Quick order, autocomplete and the cart must keep working when the customer item number index fails; they show no item numbers then.
            $this->getLogger()->error(static::LOG_MESSAGE_SEARCH_FAILED, ['exception' => $exception]);

            return $customerItemNumberCollectionTransfer;
        }

        return $this->mapResultSetToCustomerItemNumberCollectionTransfer($resultSet, $ownerKey, $normalizedItemNumbers, $customerItemNumberCollectionTransfer);
    }

    /**
     * @param list<int> $productConcreteIds
     * @param array<string> $itemNumbers
     * @param list<string> $normalizedItemNumbers
     */
    protected function hasSearchableCondition(array $productConcreteIds, array $itemNumbers, array $normalizedItemNumbers): bool
    {
        if ($itemNumbers !== []) {
            return $normalizedItemNumbers !== [];
        }

        return $productConcreteIds !== [];
    }

    protected function findOwnerKeyWithItemNumbers(?CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer): ?string
    {
        $companyUserTransfer = $customerItemNumberConditionsTransfer?->getCompanyUser();

        if ($companyUserTransfer === null) {
            return null;
        }

        $ownerKey = $this->customerItemNumberOwnerResolver->findOwnerKey($companyUserTransfer);

        if ($ownerKey === null || !$this->customerItemNumberOwnerFlagReader->hasOwnerFlag($ownerKey)) {
            return null;
        }

        return $ownerKey;
    }

    /**
     * @param array<string> $itemNumbers
     *
     * @return list<string>
     */
    protected function normalizeItemNumbers(array $itemNumbers): array
    {
        $normalizedItemNumbers = [];

        foreach ($itemNumbers as $itemNumber) {
            $normalizedItemNumber = mb_strtolower(trim($itemNumber));

            // A value longer than an item number can never match, so it costs no request.
            if ($normalizedItemNumber === '' || mb_strlen($normalizedItemNumber) > ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH) {
                continue;
            }

            $normalizedItemNumbers[$normalizedItemNumber] = $normalizedItemNumber;
        }

        return array_values($normalizedItemNumbers);
    }

    /**
     * @param list<int> $productConcreteIds
     * @param list<string> $normalizedItemNumbers
     */
    protected function createSearchQuery(string $ownerKey, array $productConcreteIds, array $normalizedItemNumbers, ?string $storeName): QueryInterface
    {
        if ($productConcreteIds !== []) {
            return new CustomerItemNumberIdsQuery($this->generateSearchDocumentIds($ownerKey, $productConcreteIds), $storeName);
        }

        $ownerNumbers = array_map(
            static fn (string $normalizedItemNumber): string => $ownerKey . ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR . $normalizedItemNumber,
            $normalizedItemNumbers,
        );

        return new CustomerItemNumberOwnerNumbersQuery($ownerNumbers, $storeName);
    }

    /**
     * @param list<int> $productConcreteIds
     *
     * @return list<string>
     */
    protected function generateSearchDocumentIds(string $ownerKey, array $productConcreteIds): array
    {
        $searchDocumentIds = [];

        foreach ($productConcreteIds as $idProductConcrete) {
            $searchDocumentIds[] = $this->customerItemNumberKeyGenerator->generateSearchDocumentId($ownerKey, (int)$idProductConcrete);
        }

        return $searchDocumentIds;
    }

    /**
     * @param list<string> $normalizedItemNumbers
     */
    protected function mapResultSetToCustomerItemNumberCollectionTransfer(
        ResultSet $resultSet,
        string $ownerKey,
        array $normalizedItemNumbers,
        CustomerItemNumberCollectionTransfer $customerItemNumberCollectionTransfer,
    ): CustomerItemNumberCollectionTransfer {
        foreach ($resultSet->getResults() as $result) {
            $customerItemNumberTransfer = $this->customerItemNumberSearchDocumentMapper
                ->mapSearchDocumentSourceToCustomerItemNumberTransfer($result->getSource(), new CustomerItemNumberTransfer());

            if ($customerItemNumberTransfer->getOwnerKey() !== $ownerKey) {
                continue;
            }

            // The ID query does not filter by item number, so the item number condition applies here.
            if ($normalizedItemNumbers !== [] && !in_array(mb_strtolower($customerItemNumberTransfer->getItemNumberOrFail()), $normalizedItemNumbers, true)) {
                continue;
            }

            $customerItemNumberCollectionTransfer->addCustomerItemNumber($customerItemNumberTransfer);
        }

        return $customerItemNumberCollectionTransfer;
    }
}
