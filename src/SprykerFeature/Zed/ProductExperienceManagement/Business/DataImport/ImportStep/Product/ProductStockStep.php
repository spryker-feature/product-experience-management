<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\Stock\Persistence\SpyStock;
use Orm\Zed\Stock\Persistence\SpyStockProductQuery;
use Orm\Zed\Stock\Persistence\SpyStockQuery;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductStockStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    /**
     * @var array<string, int|null>
     */
    protected static array $productConcreteIdCache = [];

    public function __construct(
        protected ProductAvailabilityUpdaterInterface $availabilityUpdater,
        protected ProductRowReaderInterface $productRowReader,
    ) {
    }

    /**
     * @var array<string, \Orm\Zed\Stock\Persistence\SpyStock|null>
     */
    protected static array $stockCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productConcreteIdCache = [];
        static::$stockCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $processedProductAbstractIds = [];
        $processedConcreteSkus = [];

        foreach ($rows as $row) {
            $concreteSku = $this->getConcreteSku($row);

            if ($concreteSku === '') {
                continue;
            }

            $stockEntries = $this->productRowReader->getStockEntries($row, $propertyNamesInFile);

            if ($stockEntries === []) {
                continue;
            }

            $idProduct = $this->findProductConcreteId($concreteSku);

            if ($idProduct === null) {
                continue;
            }

            $this->upsertStockEntries($idProduct, $stockEntries);

            $abstractSku = trim($row[static::COLUMN_ABSTRACT_SKU] ?? '');
            $isNeverOutOfStock = array_reduce($stockEntries, static fn (bool $carry, array $entry): bool => $carry || $entry[ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_NEVER_OUT_OF_STOCK], false);
            $processedConcreteSkus[$concreteSku] = [
                ProductAvailabilityUpdaterInterface::SKU_DATA_KEY_ID_PRODUCT => $idProduct,
                ProductAvailabilityUpdaterInterface::SKU_DATA_KEY_ABSTRACT_SKU => $abstractSku,
                ProductAvailabilityUpdaterInterface::SKU_DATA_KEY_IS_NEVER_OUT_OF_STOCK => $isNeverOutOfStock,
            ];
            $processedProductAbstractIds[] = $this->findProductAbstractId($concreteSku);
        }

        $this->commit();
        $this->availabilityUpdater->updateAvailabilityForConcreteSkus($processedConcreteSkus, $response);
        $this->addPublishEvents($processedProductAbstractIds, $response);

        return $response;
    }

    /**
     * @param array<array{warehouseName: string, fileHeader: string, quantity: int, isNeverOutOfStock: bool, isValid: bool, rawValue: string, isEmpty: bool}> $stockEntries
     */
    protected function upsertStockEntries(int $idProduct, array $stockEntries): void
    {
        foreach ($stockEntries as $entry) {
            $stockEntity = $this->findStockEntity($entry[ProductRowReaderInterface::STOCK_ENTRY_KEY_WAREHOUSE_NAME]);

            if ($stockEntity === null) {
                continue;
            }

            $this->upsertStockProduct($idProduct, $stockEntity->getIdStock(), $entry[ProductRowReaderInterface::STOCK_ENTRY_KEY_QUANTITY], $entry[ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_NEVER_OUT_OF_STOCK], $entry[ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_EMPTY]);
        }
    }

    protected function upsertStockProduct(int $idProduct, int $idStock, int $quantity, bool $isNeverOutOfStock, bool $isEmpty): void
    {
        $stockProductEntity = SpyStockProductQuery::create()
            ->filterByFkProduct($idProduct)
            ->filterByFkStock($idStock)
            ->findOneOrCreate();

        if ($isEmpty && $stockProductEntity->isNew()) {
            return;
        }

        $stockProductEntity->setFkProduct($idProduct);
        $stockProductEntity->setFkStock($idStock);
        $stockProductEntity->setQuantity((string)$quantity);
        $stockProductEntity->setIsNeverOutOfStock($isNeverOutOfStock);

        if ($stockProductEntity->isNew() || $stockProductEntity->isModified()) {
            $this->persist($stockProductEntity);
        }
    }

    protected function findStockEntity(string $stockName): ?SpyStock
    {
        if (!array_key_exists($stockName, static::$stockCache)) {
            static::$stockCache[$stockName] = SpyStockQuery::create()
                ->filterByName($stockName)
                ->findOne();
        }

        return static::$stockCache[$stockName];
    }

    protected function findProductConcreteId(string $concreteSku): ?int
    {
        if (!array_key_exists($concreteSku, static::$productConcreteIdCache)) {
            static::$productConcreteIdCache[$concreteSku] = SpyProductQuery::create()
                ->filterBySku($concreteSku)
                ->findOne()
                ?->getIdProduct();
        }

        return static::$productConcreteIdCache[$concreteSku];
    }

    protected function findProductAbstractId(string $concreteSku): ?int
    {
        $idProduct = static::$productConcreteIdCache[$concreteSku] ?? null;

        if ($idProduct === null) {
            return null;
        }

        return SpyProductQuery::create()
            ->filterByIdProduct($idProduct)
            ->findOne()
            ?->getFkProductAbstract();
    }

    /**
     * @param array<int|null> $productAbstractIds
     */
    protected function addPublishEvents(array $productAbstractIds, ImportStepResponseTransfer $response): void
    {
        foreach (array_unique(array_filter($productAbstractIds)) as $idProductAbstract) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );
        }
    }
}
