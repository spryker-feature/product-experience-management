<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractStoreTableMap;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractStore;
use Orm\Zed\Product\Persistence\SpyProductAbstractStoreQuery;
use Orm\Zed\Store\Persistence\SpyStore;
use Orm\Zed\Store\Persistence\SpyStoreQuery;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductAbstractStoreStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;
    use TransactionTrait;

    /**
     * @var array<string, int|null>
     */
    protected static array $productAbstractIdCache = [];

    /**
     * @var array<string, \Orm\Zed\Store\Persistence\SpyStore|null>
     */
    protected static array $storeCache = [];

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productAbstractIdCache = [];
        static::$storeCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $requestedStoreIdsGroupedByIdProductAbstract = $this->collectRequestedStoreIds($importStepRequestTransfer);
        $existingStoreIdsGroupedByIdProductAbstract = $this->getExistingStoreIdsGroupedByIdProductAbstract(array_keys($requestedStoreIdsGroupedByIdProductAbstract));

        $this->getTransactionHandler()->handleTransaction(function () use ($requestedStoreIdsGroupedByIdProductAbstract, $existingStoreIdsGroupedByIdProductAbstract): void {
            $this->syncStoreRelations($requestedStoreIdsGroupedByIdProductAbstract, $existingStoreIdsGroupedByIdProductAbstract);
            $this->commit();
        });

        return $response;
    }

    /**
     * @param array<int, array<int>> $requestedStoreIdsGroupedByIdProductAbstract
     * @param array<int, array<int>> $existingStoreIdsGroupedByIdProductAbstract
     */
    protected function syncStoreRelations(array $requestedStoreIdsGroupedByIdProductAbstract, array $existingStoreIdsGroupedByIdProductAbstract): void
    {
        foreach ($requestedStoreIdsGroupedByIdProductAbstract as $idProductAbstract => $requestedStoreIds) {
            $existingStoreIds = $existingStoreIdsGroupedByIdProductAbstract[$idProductAbstract] ?? [];

            $this->unassignStores($idProductAbstract, $this->getStoreIdsToUnassign($requestedStoreIds, $existingStoreIds));
            $this->assignStores($idProductAbstract, $this->getStoreIdsToAssign($requestedStoreIds, $existingStoreIds));
        }
    }

    /**
     * @param array<int> $requestedStoreIds
     * @param array<int> $existingStoreIds
     *
     * @return array<int>
     */
    protected function getStoreIdsToAssign(array $requestedStoreIds, array $existingStoreIds): array
    {
        return array_values(array_diff($requestedStoreIds, $existingStoreIds));
    }

    /**
     * @param array<int> $requestedStoreIds
     * @param array<int> $existingStoreIds
     *
     * @return array<int>
     */
    protected function getStoreIdsToUnassign(array $requestedStoreIds, array $existingStoreIds): array
    {
        return array_values(array_diff($existingStoreIds, $requestedStoreIds));
    }

    /**
     * @return array<int, array<int>>
     */
    protected function collectRequestedStoreIds(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $isSimpleProductImport = $this->isSimpleProductImport($importStepRequestTransfer);
        $requestedStoreIdsGroupedByIdProductAbstract = [];

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $isSimpleProductImport)) {
                continue;
            }

            $idProductAbstract = $this->findProductAbstractId($this->getAbstractSku($row));

            if ($idProductAbstract === null) {
                continue;
            }

            $requestedStoreIdsGroupedByIdProductAbstract[$idProductAbstract] = $this->getStoreIds($row);
        }

        return $requestedStoreIdsGroupedByIdProductAbstract;
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<int>
     */
    protected function getStoreIds(array $row): array
    {
        $storeIds = [];

        foreach ($this->productRowReader->getListValues(trim($row[static::COLUMN_STORES] ?? '')) as $storeName) {
            $storeIds[] = $this->findStoreEntity($storeName)?->getIdStore();
        }

        return array_values(array_unique(array_filter($storeIds)));
    }

    protected function findProductAbstractId(string $abstractSku): ?int
    {
        if (!array_key_exists($abstractSku, static::$productAbstractIdCache)) {
            static::$productAbstractIdCache[$abstractSku] = SpyProductAbstractQuery::create()
                ->filterBySku($abstractSku)
                ->findOne()
                ?->getIdProductAbstract();
        }

        return static::$productAbstractIdCache[$abstractSku];
    }

    protected function findStoreEntity(string $storeName): ?SpyStore
    {
        if (!array_key_exists($storeName, static::$storeCache)) {
            static::$storeCache[$storeName] = SpyStoreQuery::create()
                ->filterByName($storeName)
                ->findOne();
        }

        return static::$storeCache[$storeName];
    }

    /**
     * @param array<int> $productAbstractIds
     *
     * @return array<int, array<int>>
     */
    protected function getExistingStoreIdsGroupedByIdProductAbstract(array $productAbstractIds): array
    {
        if ($productAbstractIds === []) {
            return [];
        }

        $productAbstractStoreRows = SpyProductAbstractStoreQuery::create()
            ->filterByFkProductAbstract_In($productAbstractIds)
            ->select([SpyProductAbstractStoreTableMap::COL_FK_PRODUCT_ABSTRACT, SpyProductAbstractStoreTableMap::COL_FK_STORE])
            ->find();

        $existingStoreIdsGroupedByIdProductAbstract = [];

        foreach ($productAbstractStoreRows as $productAbstractStoreRow) {
            $idProductAbstract = (int)$productAbstractStoreRow[SpyProductAbstractStoreTableMap::COL_FK_PRODUCT_ABSTRACT];
            $existingStoreIdsGroupedByIdProductAbstract[$idProductAbstract][] = (int)$productAbstractStoreRow[SpyProductAbstractStoreTableMap::COL_FK_STORE];
        }

        return $existingStoreIdsGroupedByIdProductAbstract;
    }

    /**
     * @param array<int> $storeIds
     */
    protected function unassignStores(int $idProductAbstract, array $storeIds): void
    {
        if ($storeIds === []) {
            return;
        }

        $productAbstractStoreEntities = SpyProductAbstractStoreQuery::create()
            ->filterByFkProductAbstract($idProductAbstract)
            ->filterByFkStore_In($storeIds)
            ->find();

        foreach ($productAbstractStoreEntities as $productAbstractStoreEntity) {
            $this->remove($productAbstractStoreEntity);
        }
    }

    /**
     * @param array<int> $storeIds
     */
    protected function assignStores(int $idProductAbstract, array $storeIds): void
    {
        foreach ($storeIds as $idStore) {
            $this->persist(
                (new SpyProductAbstractStore())
                    ->setFkProductAbstract($idProductAbstract)
                    ->setFkStore($idStore),
            );
        }
    }
}
