<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberSearchTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\FilterTransfer;
use Generated\Shared\Transfer\PaginationTransfer;
use Generated\Shared\Transfer\SynchronizationDataTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\CompanyBusinessUnit\Persistence\Map\SpyCompanyBusinessUnitTableMap;
use Orm\Zed\CompanyUser\Persistence\Map\SpyCompanyUserTableMap;
use Orm\Zed\Customer\Persistence\Map\SpyCustomerTableMap;
use Orm\Zed\Product\Persistence\Map\SpyProductTableMap;
use Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberStorageTableMap;
use Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberTableMap;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use Propel\Runtime\Collection\Collection;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;
use Spryker\Zed\Synchronization\Persistence\Propel\Formatter\SynchronizationDataTransferObjectFormatter;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementPersistenceFactory getFactory()
 *
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
class ProductExperienceManagementRepository extends AbstractRepository implements ProductExperienceManagementRepositoryInterface
{
    protected const string COLUMN_ALIAS_SKU = 'sku';

    protected const string COLUMN_ALIAS_COUNT = 'count';

    protected const string COLUMN_ALIAS_ID_PRODUCT_ABSTRACT = 'id_product_abstract';

    /**
     * @var array<string, string>
     */
    protected const array CUSTOMER_ITEM_NUMBER_SORTABLE_FIELDS = [
        CustomerItemNumberTransfer::ID_CUSTOMER_ITEM_NUMBER => SpyCustomerItemNumberTableMap::COL_ID_CUSTOMER_ITEM_NUMBER,
        CustomerItemNumberTransfer::OWNER_KEY => SpyCustomerItemNumberTableMap::COL_OWNER_KEY,
        CustomerItemNumberTransfer::ID_COMPANY => SpyCustomerItemNumberTableMap::COL_FK_COMPANY,
        CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => SpyCustomerItemNumberTableMap::COL_FK_PRODUCT,
        CustomerItemNumberTransfer::SKU => SpyProductTableMap::COL_SKU,
        CustomerItemNumberTransfer::ITEM_NUMBER => SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER,
        CustomerItemNumberTransfer::CREATED_AT => SpyCustomerItemNumberTableMap::COL_CREATED_AT,
        CustomerItemNumberTransfer::UPDATED_AT => SpyCustomerItemNumberTableMap::COL_UPDATED_AT,
    ];

    /**
     * @param array<int> $productManagementAttributeIds
     *
     * @return array<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getSynchronizationDataTransfers(
        array $productManagementAttributeIds,
        ?FilterTransfer $filterTransfer = null,
    ): array {
        $query = $this->getFactory()->createProductAttributeStorageQuery();

        if ($productManagementAttributeIds) {
            $query->filterByFkProductManagementAttribute_In($productManagementAttributeIds);
        }

        $productAttributeStorageEntities = $this->buildQueryFromCriteria($query, $filterTransfer)
            ->setFormatter(SynchronizationDataTransferObjectFormatter::class)
            ->find();

        return $this->getFactory()
            ->createProductAttributeStorageMapper()
            ->mapProductAttributeStorageEntitiesToSynchronizationDataTransfers($productAttributeStorageEntities);
    }

    /**
     * @module Product
     */
    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
        string $ownerLevel,
    ): CustomerItemNumberCollectionTransfer {
        $customerItemNumberCollectionTransfer = new CustomerItemNumberCollectionTransfer();
        $customerItemNumberQuery = $this->getFactory()
            ->createCustomerItemNumberQuery()
            ->joinSpyProduct()
            ->withColumn(SpyProductTableMap::COL_SKU, static::COLUMN_ALIAS_SKU);

        $customerItemNumberQuery = $this->applyCustomerItemNumberOwnerLevelFilter($customerItemNumberQuery, $ownerLevel);
        $customerItemNumberQuery = $this->applyCustomerItemNumberConditions(
            $customerItemNumberQuery,
            $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditions(),
        );
        $customerItemNumberQuery = $this->applyCustomerItemNumberSorting(
            $customerItemNumberQuery,
            $customerItemNumberCriteriaTransfer->getSortCollection(),
        );

        $paginationTransfer = $customerItemNumberCriteriaTransfer->getPagination();

        if ($paginationTransfer !== null) {
            [$customerItemNumberQuery, $paginationTransfer] = $this->applyCustomerItemNumberPagination($customerItemNumberQuery, $paginationTransfer);
            $customerItemNumberCollectionTransfer->setPagination($paginationTransfer);
        }

        return $this->getFactory()
            ->createCustomerItemNumberMapper()
            ->mapCustomerItemNumberEntitiesToCustomerItemNumberCollectionTransfer(
                $customerItemNumberQuery->find(),
                $customerItemNumberCollectionTransfer,
            );
    }

    /**
     * @param list<string> $ownerKeys
     *
     * @return array<string, int>
     */
    public function countCustomerItemNumbersGroupedByOwnerKey(array $ownerKeys): array
    {
        if ($ownerKeys === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<array<string, mixed>> $countRows */
        $countRows = $this->getFactory()
            ->createCustomerItemNumberQuery()
            ->filterByOwnerKey_In($ownerKeys)
            ->filterByIsActive(true)
            ->groupByOwnerKey()
            ->withColumn('COUNT(*)', static::COLUMN_ALIAS_COUNT)
            ->select([SpyCustomerItemNumberTableMap::COL_OWNER_KEY, static::COLUMN_ALIAS_COUNT])
            ->find();

        $countsIndexedByOwnerKey = [];

        foreach ($countRows as $countRow) {
            $countsIndexedByOwnerKey[(string)$countRow[SpyCustomerItemNumberTableMap::COL_OWNER_KEY]] = (int)$countRow[static::COLUMN_ALIAS_COUNT];
        }

        return $countsIndexedByOwnerKey;
    }

    /**
     * @module Company
     *
     * @param list<int> $companyIds
     *
     * @return list<int>
     */
    public function getExistingCompanyIds(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<int> $existingCompanyIds */
        $existingCompanyIds = $this->getFactory()
            ->getCompanyPropelQuery()
            ->filterByIdCompany_In($companyIds)
            ->select([SpyCompanyTableMap::COL_ID_COMPANY])
            ->find();

        return array_values(array_map('intval', $existingCompanyIds->getData()));
    }

    /**
     * @module CompanyBusinessUnit
     *
     * @param list<int> $companyBusinessUnitIds
     *
     * @return array<int, int>
     */
    public function getCompanyIdsIndexedByCompanyBusinessUnitIds(array $companyBusinessUnitIds): array
    {
        if ($companyBusinessUnitIds === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<array<string, mixed>> $companyBusinessUnitRows */
        $companyBusinessUnitRows = $this->getFactory()
            ->getCompanyBusinessUnitPropelQuery()
            ->filterByIdCompanyBusinessUnit_In($companyBusinessUnitIds)
            ->select([SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT, SpyCompanyBusinessUnitTableMap::COL_FK_COMPANY])
            ->find();

        $companyIdsIndexedByCompanyBusinessUnitIds = [];

        foreach ($companyBusinessUnitRows as $companyBusinessUnitRow) {
            $idCompanyBusinessUnit = (int)$companyBusinessUnitRow[SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT];
            $companyIdsIndexedByCompanyBusinessUnitIds[$idCompanyBusinessUnit] = (int)$companyBusinessUnitRow[SpyCompanyBusinessUnitTableMap::COL_FK_COMPANY];
        }

        return $companyIdsIndexedByCompanyBusinessUnitIds;
    }

    /**
     * @module CompanyUser
     *
     * @param list<int> $companyIds
     * @param list<int> $customerIds
     *
     * @return array<int, list<int>>
     */
    public function getCompanyUserCustomerIdsGroupedByIdCompany(array $companyIds, array $customerIds): array
    {
        if ($companyIds === [] || $customerIds === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<array<string, mixed>> $companyUserRows */
        $companyUserRows = $this->getFactory()
            ->getCompanyUserPropelQuery()
            ->filterByFkCompany_In($companyIds)
            ->filterByFkCustomer_In($customerIds)
            ->select([SpyCompanyUserTableMap::COL_FK_COMPANY, SpyCompanyUserTableMap::COL_FK_CUSTOMER])
            ->find();

        $customerIdsGroupedByIdCompany = [];

        foreach ($companyUserRows as $companyUserRow) {
            $customerIdsGroupedByIdCompany[(int)$companyUserRow[SpyCompanyUserTableMap::COL_FK_COMPANY]][] = (int)$companyUserRow[SpyCompanyUserTableMap::COL_FK_CUSTOMER];
        }

        return $customerIdsGroupedByIdCompany;
    }

    /**
     * @module Product
     *
     * @param list<int> $productConcreteIds
     *
     * @return list<int>
     */
    public function getExistingProductConcreteIds(array $productConcreteIds): array
    {
        if ($productConcreteIds === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<int> $existingProductConcreteIds */
        $existingProductConcreteIds = $this->getFactory()
            ->getProductPropelQuery()
            ->filterByIdProduct_In($productConcreteIds)
            ->select([SpyProductTableMap::COL_ID_PRODUCT])
            ->find();

        return array_values(array_map('intval', $existingProductConcreteIds->getData()));
    }

    /**
     * @module Company
     */
    public function findIdCompanyByKey(string $companyKey): ?int
    {
        /** @var int|null $idCompany */
        $idCompany = $this->getFactory()
            ->getCompanyPropelQuery()
            ->filterByKey($companyKey)
            ->select([SpyCompanyTableMap::COL_ID_COMPANY])
            ->findOne();

        return $idCompany === null ? null : (int)$idCompany;
    }

    /**
     * @module CompanyBusinessUnit
     */
    public function findCustomerItemNumberOwnerByCompanyBusinessUnitKey(string $companyBusinessUnitKey): ?CustomerItemNumberOwnerTransfer
    {
        /** @var array<string, mixed>|null $companyBusinessUnitRow */
        $companyBusinessUnitRow = $this->getFactory()
            ->getCompanyBusinessUnitPropelQuery()
            ->filterByKey($companyBusinessUnitKey)
            ->select([SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT, SpyCompanyBusinessUnitTableMap::COL_FK_COMPANY])
            ->findOne();

        if ($companyBusinessUnitRow === null) {
            return null;
        }

        return (new CustomerItemNumberOwnerTransfer())
            ->setIdCompanyBusinessUnit((int)$companyBusinessUnitRow[SpyCompanyBusinessUnitTableMap::COL_ID_COMPANY_BUSINESS_UNIT])
            ->setIdCompany((int)$companyBusinessUnitRow[SpyCompanyBusinessUnitTableMap::COL_FK_COMPANY]);
    }

    /**
     * @module Customer
     */
    public function findCustomerNameByIdCustomer(int $idCustomer): ?string
    {
        /** @var array<string, string|null>|null $customerRow */
        $customerRow = $this->getFactory()
            ->getCustomerPropelQuery()
            ->filterByIdCustomer($idCustomer)
            ->select([SpyCustomerTableMap::COL_FIRST_NAME, SpyCustomerTableMap::COL_LAST_NAME])
            ->findOne();

        if ($customerRow === null) {
            return null;
        }

        return trim(sprintf('%s %s', $customerRow[SpyCustomerTableMap::COL_FIRST_NAME], $customerRow[SpyCustomerTableMap::COL_LAST_NAME]));
    }

    /**
     * @module Customer
     */
    public function findIdCustomerByCustomerReference(string $customerReference): ?int
    {
        /** @var int|null $idCustomer */
        $idCustomer = $this->getFactory()
            ->getCustomerPropelQuery()
            ->filterByCustomerReference($customerReference)
            ->select([SpyCustomerTableMap::COL_ID_CUSTOMER])
            ->findOne();

        return $idCustomer === null ? null : (int)$idCustomer;
    }

    protected function applyCustomerItemNumberOwnerLevelFilter(
        SpyCustomerItemNumberQuery $customerItemNumberQuery,
        string $ownerLevel,
    ): SpyCustomerItemNumberQuery {
        $isCompanyBusinessUnitLevel = $ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;
        $isCustomerLevel = $ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER;

        return $customerItemNumberQuery
            ->filterByFkCompanyBusinessUnit(null, $isCompanyBusinessUnitLevel ? Criteria::ISNOTNULL : Criteria::ISNULL)
            ->filterByFkCustomer(null, $isCustomerLevel ? Criteria::ISNOTNULL : Criteria::ISNULL);
    }

    /**
     * @module Product
     */
    protected function applyCustomerItemNumberConditions(
        SpyCustomerItemNumberQuery $customerItemNumberQuery,
        ?CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer,
    ): SpyCustomerItemNumberQuery {
        if ($customerItemNumberConditionsTransfer === null) {
            return $customerItemNumberQuery;
        }

        if ($customerItemNumberConditionsTransfer->getCustomerItemNumberIds() !== []) {
            $customerItemNumberQuery->filterByIdCustomerItemNumber_In($customerItemNumberConditionsTransfer->getCustomerItemNumberIds());
        }

        if ($customerItemNumberConditionsTransfer->getOwnerKeys() !== []) {
            $customerItemNumberQuery->filterByOwnerKey_In($customerItemNumberConditionsTransfer->getOwnerKeys());
        }

        if ($customerItemNumberConditionsTransfer->getCompanyIds() !== []) {
            $customerItemNumberQuery->filterByFkCompany_In($customerItemNumberConditionsTransfer->getCompanyIds());
        }

        if ($customerItemNumberConditionsTransfer->getProductConcreteIds() !== []) {
            $customerItemNumberQuery->filterByFkProduct_In($customerItemNumberConditionsTransfer->getProductConcreteIds());
        }

        if ($customerItemNumberConditionsTransfer->getSkus() !== []) {
            $customerItemNumberQuery
                ->useSpyProductQuery()
                    ->filterBySku_In($customerItemNumberConditionsTransfer->getSkus())
                ->endUse();
        }

        if ($customerItemNumberConditionsTransfer->getItemNumbers() !== []) {
            $customerItemNumberQuery->where(
                sprintf('LOWER(%s) IN ?', SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER),
                $this->normalizeItemNumbersForComparison($customerItemNumberConditionsTransfer->getItemNumbers()),
            );
        }

        return $this->applyCustomerItemNumberStatusAndOwnerConditions($customerItemNumberQuery, $customerItemNumberConditionsTransfer);
    }

    protected function applyCustomerItemNumberStatusAndOwnerConditions(
        SpyCustomerItemNumberQuery $customerItemNumberQuery,
        CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer,
    ): SpyCustomerItemNumberQuery {
        if ($customerItemNumberConditionsTransfer->getIsActive() !== null) {
            $customerItemNumberQuery->filterByIsActive($customerItemNumberConditionsTransfer->getIsActive());
        }

        if ($customerItemNumberConditionsTransfer->getSources() !== []) {
            $customerItemNumberQuery->filterBySource_In($customerItemNumberConditionsTransfer->getSources());
        }

        if ($customerItemNumberConditionsTransfer->getBusinessUnitIds() !== []) {
            $customerItemNumberQuery->filterByFkCompanyBusinessUnit_In($customerItemNumberConditionsTransfer->getBusinessUnitIds());
        }

        if ($customerItemNumberConditionsTransfer->getCustomerIds() !== []) {
            $customerItemNumberQuery->filterByFkCustomer_In($customerItemNumberConditionsTransfer->getCustomerIds());
        }

        return $customerItemNumberQuery;
    }

    /**
     * @param array<string> $itemNumbers
     *
     * @return list<string>
     */
    protected function normalizeItemNumbersForComparison(array $itemNumbers): array
    {
        return array_values(array_unique(array_map(
            static fn (string $itemNumber): string => mb_strtolower(trim($itemNumber)),
            $itemNumbers,
        )));
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\SortTransfer> $sortTransfers
     */
    protected function applyCustomerItemNumberSorting(
        SpyCustomerItemNumberQuery $customerItemNumberQuery,
        ArrayObject $sortTransfers,
    ): SpyCustomerItemNumberQuery {
        foreach ($sortTransfers as $sortTransfer) {
            $column = static::CUSTOMER_ITEM_NUMBER_SORTABLE_FIELDS[(string)$sortTransfer->getField()] ?? null;

            if ($column === null) {
                continue;
            }

            $customerItemNumberQuery->orderBy($column, $sortTransfer->getIsAscending() === false ? Criteria::DESC : Criteria::ASC);
        }

        return $customerItemNumberQuery->orderBy(SpyCustomerItemNumberTableMap::COL_ID_CUSTOMER_ITEM_NUMBER, Criteria::ASC);
    }

    /**
     * @return array{0: \Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery, 1: \Generated\Shared\Transfer\PaginationTransfer}
     */
    protected function applyCustomerItemNumberPagination(
        SpyCustomerItemNumberQuery $customerItemNumberQuery,
        PaginationTransfer $paginationTransfer,
    ): array {
        $resultPaginationTransfer = (new PaginationTransfer())
            ->fromArray($paginationTransfer->modifiedToArray(), true)
            ->setNbResults($customerItemNumberQuery->count());

        $limit = $paginationTransfer->getLimit() ?? $paginationTransfer->getMaxPerPage();

        if ($limit === null) {
            return [$customerItemNumberQuery, $resultPaginationTransfer];
        }

        $limit = max(1, $limit);
        $offset = $paginationTransfer->getOffset() ?? (max(1, (int)$paginationTransfer->getPage()) - 1) * $limit;

        $customerItemNumberQuery
            ->setLimit($limit)
            ->setOffset(max(0, $offset));

        return [$customerItemNumberQuery, $resultPaginationTransfer];
    }

    /**
     * @module Product
     *
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function getCustomerItemNumbersForSearchPublish(array $customerItemNumberIds): array
    {
        if ($customerItemNumberIds === []) {
            return [];
        }

        $customerItemNumberEntities = $this->getFactory()
            ->createCustomerItemNumberQuery()
            ->filterByIdCustomerItemNumber_In($customerItemNumberIds)
            ->joinSpyProduct()
            ->withColumn(SpyProductTableMap::COL_SKU, static::COLUMN_ALIAS_SKU)
            ->withColumn(SpyProductTableMap::COL_FK_PRODUCT_ABSTRACT, static::COLUMN_ALIAS_ID_PRODUCT_ABSTRACT)
            ->find();

        $customerItemNumberMapper = $this->getFactory()->createCustomerItemNumberMapper();
        $customerItemNumberTransfers = [];

        foreach ($customerItemNumberEntities as $customerItemNumberEntity) {
            $customerItemNumberTransfers[] = $customerItemNumberMapper
                ->mapCustomerItemNumberEntityToCustomerItemNumberTransfer($customerItemNumberEntity, new CustomerItemNumberTransfer())
                ->setIdProductAbstract((int)$customerItemNumberEntity->getVirtualColumn(static::COLUMN_ALIAS_ID_PRODUCT_ABSTRACT));
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function getCustomerItemNumbersForPublishTrigger(int $offset, int $limit): array
    {
        // Only the IDs: no product join and no count, as the trigger reads the whole table chunk by chunk.
        $customerItemNumberIds = $this->getFactory()
            ->createCustomerItemNumberQuery()
            ->select([SpyCustomerItemNumberTableMap::COL_ID_CUSTOMER_ITEM_NUMBER])
            ->orderBy(SpyCustomerItemNumberTableMap::COL_ID_CUSTOMER_ITEM_NUMBER, Criteria::ASC)
            ->setOffset(max(0, $offset))
            ->setLimit(max(1, $limit))
            ->find()
            ->getData();

        $customerItemNumberTransfers = [];

        foreach ($customerItemNumberIds as $idCustomerItemNumber) {
            $customerItemNumberTransfers[] = (new CustomerItemNumberTransfer())->setIdCustomerItemNumber((int)$idCustomerItemNumber);
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberSearchTransfer>
     */
    public function getCustomerItemNumberSearchesByCustomerItemNumberIds(array $customerItemNumberIds): array
    {
        if ($customerItemNumberIds === []) {
            return [];
        }

        $customerItemNumberSearchEntities = $this->getFactory()
            ->createCustomerItemNumberSearchQuery()
            ->filterByFkCustomerItemNumber_In($customerItemNumberIds)
            ->find();

        $customerItemNumberSearchTransfers = [];

        foreach ($customerItemNumberSearchEntities as $customerItemNumberSearchEntity) {
            $customerItemNumberSearchTransfers[] = (new CustomerItemNumberSearchTransfer())
                ->setIdCustomerItemNumber($customerItemNumberSearchEntity->getFkCustomerItemNumber())
                ->setKey($customerItemNumberSearchEntity->getKey())
                ->setData($customerItemNumberSearchEntity->getData() ?? []);
        }

        return $customerItemNumberSearchTransfers;
    }

    /**
     * @param list<string> $ownerKeys
     *
     * @return list<string>
     */
    public function getOwnerKeysWithCustomerItemNumberStorage(array $ownerKeys): array
    {
        if ($ownerKeys === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<string> $ownerKeyCollection */
        $ownerKeyCollection = $this->getFactory()
            ->createCustomerItemNumberStorageQuery()
            ->filterByOwnerKey_In($ownerKeys)
            ->select([SpyCustomerItemNumberStorageTableMap::COL_OWNER_KEY])
            ->find();

        return array_values(array_map('strval', $ownerKeyCollection->getData()));
    }

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getCustomerItemNumberSearchSynchronizationDataTransfers(FilterTransfer $filterTransfer, array $customerItemNumberIds): array
    {
        $customerItemNumberSearchQuery = $this->getFactory()->createCustomerItemNumberSearchQuery();

        if ($customerItemNumberIds !== []) {
            $customerItemNumberSearchQuery->filterByFkCustomerItemNumber_In($customerItemNumberIds);
        }

        return $this->mapSynchronizationEntitiesToSynchronizationDataTransfers(
            $this->applySynchronizationFilter($customerItemNumberSearchQuery, $filterTransfer)->find(),
        );
    }

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getCustomerItemNumberStorageSynchronizationDataTransfers(FilterTransfer $filterTransfer, array $customerItemNumberIds): array
    {
        $customerItemNumberStorageQuery = $this->getFactory()->createCustomerItemNumberStorageQuery();

        if ($customerItemNumberIds !== []) {
            /** @var \Propel\Runtime\Collection\ArrayCollection<string> $ownerKeyCollection */
            $ownerKeyCollection = $this->getFactory()
                ->createCustomerItemNumberQuery()
                ->filterByIdCustomerItemNumber_In($customerItemNumberIds)
                ->select([SpyCustomerItemNumberTableMap::COL_OWNER_KEY])
                ->distinct()
                ->find();
            $ownerKeys = $ownerKeyCollection->getData();

            if ($ownerKeys === []) {
                return [];
            }

            $customerItemNumberStorageQuery->filterByOwnerKey_In($ownerKeys);
        }

        return $this->mapSynchronizationEntitiesToSynchronizationDataTransfers(
            $this->applySynchronizationFilter($customerItemNumberStorageQuery, $filterTransfer)->find(),
        );
    }

    /**
     * @template TQuery of \Propel\Runtime\ActiveQuery\ModelCriteria
     *
     * @param TQuery $query
     *
     * @return TQuery
     */
    protected function applySynchronizationFilter(ModelCriteria $query, FilterTransfer $filterTransfer): ModelCriteria
    {
        if ($filterTransfer->getOrderBy() !== null) {
            $query->orderBy($filterTransfer->getOrderBy());
        }

        if ($filterTransfer->getOffset() !== null) {
            $query->offset($filterTransfer->getOffset());
        }

        if ($filterTransfer->getLimit() !== null) {
            $query->limit($filterTransfer->getLimit());
        }

        return $query;
    }

    /**
     * @param \Propel\Runtime\Collection\Collection<\Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberSearch|\Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberStorage> $synchronizationEntities
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    protected function mapSynchronizationEntitiesToSynchronizationDataTransfers(Collection $synchronizationEntities): array
    {
        $synchronizationDataTransfers = [];

        foreach ($synchronizationEntities as $synchronizationEntity) {
            $synchronizationDataTransfers[] = (new SynchronizationDataTransfer())
                ->setKey($synchronizationEntity->getKey())
                ->setData($synchronizationEntity->getData());
        }

        return $synchronizationDataTransfers;
    }
}
