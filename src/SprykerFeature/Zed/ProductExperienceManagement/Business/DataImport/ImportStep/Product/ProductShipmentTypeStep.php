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
use Orm\Zed\Product\Persistence\Map\SpyProductTableMap;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\SelfServicePortal\Persistence\Map\SpyProductShipmentTypeTableMap;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductShipmentType;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductShipmentTypeQuery;
use Orm\Zed\ShipmentType\Persistence\SpyShipmentTypeQuery;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductShipmentTypeStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    /**
     * @var array<string, int|null>
     */
    protected static array $productConcreteIdCache = [];

    /**
     * @var array<int, int>
     */
    protected static array $productAbstractIdsIndexedByIdProduct = [];

    /**
     * @var array<string, \Orm\Zed\ShipmentType\Persistence\SpyShipmentType|null>
     */
    protected static array $shipmentTypeCache = [];

    protected static bool $shipmentTypeCacheWarmed = false;

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productConcreteIdCache = [];
        static::$productAbstractIdsIndexedByIdProduct = [];
        static::$shipmentTypeCache = [];
        static::$shipmentTypeCacheWarmed = false;
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        if (!$this->canImportSelfServiceContext()) {
            return $response;
        }

        $this->warmUpShipmentTypeCache();
        $this->loadProductConcreteIds($rows);

        $processedProductAbstractIds = [];
        $productIds = array_values(array_filter(static::$productConcreteIdCache));
        $shipmentTypeIdsIndexedByIdProduct = $this->getStoredShipmentTypeIdsIndexedByIdProduct($productIds);
        $productIdsToUnlinkIndexedByIdShipmentType = [];
        $shipmentTypeIdsToSaveIndexedByIdProduct = [];

        foreach ($rows as $row) {
            $concreteSku = $this->getConcreteSku($row);

            if ($concreteSku === '') {
                continue;
            }

            if (!array_key_exists(static::COLUMN_SHIPMENT_TYPES, $row)) {
                continue;
            }

            $shipmentTypesValue = $this->getShipmentTypes($row);
            $idProduct = $this->findProductConcreteId($concreteSku);

            if ($idProduct === null) {
                continue;
            }

            $shipmentTypeIdsToSaveIndexedByIdProduct[$idProduct] = $this->getShipmentTypeIds($this->productRowReader->getListValues($shipmentTypesValue));
            $processedProductAbstractIds[] = static::$productAbstractIdsIndexedByIdProduct[$idProduct] ?? null;
        }

        foreach ($shipmentTypeIdsToSaveIndexedByIdProduct as $idProduct => $shipmentTypeIds) {
            $storedShipmentTypeIds = $shipmentTypeIdsIndexedByIdProduct[$idProduct] ?? [];

            foreach (array_diff($storedShipmentTypeIds, $shipmentTypeIds) as $idShipmentType) {
                $productIdsToUnlinkIndexedByIdShipmentType[$idShipmentType][$idProduct] = $idProduct;
            }

            foreach (array_diff($shipmentTypeIds, $storedShipmentTypeIds) as $idShipmentType) {
                $this->persist((new SpyProductShipmentType())->setFkProduct($idProduct)->setFkShipmentType($idShipmentType));
            }
        }

        $this->deleteProductShipmentTypes($productIdsToUnlinkIndexedByIdShipmentType);
        $this->commit();
        $this->addPublishEvents($processedProductAbstractIds, $response);

        return $response;
    }

    /**
     * @param array<string> $shipmentTypeKeys
     *
     * @return array<int>
     */
    protected function getShipmentTypeIds(array $shipmentTypeKeys): array
    {
        $shipmentTypeIds = [];

        foreach ($shipmentTypeKeys as $shipmentTypeKey) {
            $shipmentTypeEntity = static::$shipmentTypeCache[$shipmentTypeKey] ?? null;

            if ($shipmentTypeEntity !== null) {
                $shipmentTypeIds[] = $shipmentTypeEntity->getIdShipmentType();
            }
        }

        return array_values(array_unique($shipmentTypeIds));
    }

    /**
     * @param array<int> $productIds
     *
     * @return array<int, array<int>>
     */
    protected function getStoredShipmentTypeIdsIndexedByIdProduct(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $shipmentTypeIdsIndexedByIdProduct = [];
        $relations = SpyProductShipmentTypeQuery::create()
            ->filterByFkProduct_In($productIds)
            ->select([SpyProductShipmentTypeTableMap::COL_FK_PRODUCT, SpyProductShipmentTypeTableMap::COL_FK_SHIPMENT_TYPE])
            ->find();

        foreach ($relations as $relation) {
            $idProduct = (int)$relation[SpyProductShipmentTypeTableMap::COL_FK_PRODUCT];
            $shipmentTypeIdsIndexedByIdProduct[$idProduct][] = (int)$relation[SpyProductShipmentTypeTableMap::COL_FK_SHIPMENT_TYPE];
        }

        return $shipmentTypeIdsIndexedByIdProduct;
    }

    /**
     * @param array<int, array<int, int>> $productIdsToUnlinkIndexedByIdShipmentType
     */
    protected function deleteProductShipmentTypes(array $productIdsToUnlinkIndexedByIdShipmentType): void
    {
        foreach ($productIdsToUnlinkIndexedByIdShipmentType as $idShipmentType => $productIds) {
            if ($productIds === []) {
                continue;
            }

            SpyProductShipmentTypeQuery::create()
                ->filterByFkShipmentType($idShipmentType)
                ->filterByFkProduct_In(array_values($productIds))
                ->delete();
        }
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function loadProductConcreteIds(array $rows): void
    {
        $concreteSkus = [];

        foreach ($rows as $row) {
            $concreteSku = $this->getConcreteSku($row);

            $isUnknownSku = $concreteSku !== '' && !array_key_exists($concreteSku, static::$productConcreteIdCache);

            if ($isUnknownSku && array_key_exists(static::COLUMN_SHIPMENT_TYPES, $row)) {
                $concreteSkus[$concreteSku] = $concreteSku;
                static::$productConcreteIdCache[$concreteSku] = null;
            }
        }

        if ($concreteSkus === []) {
            return;
        }

        $products = SpyProductQuery::create()
            ->filterBySku_In(array_values($concreteSkus))
            ->select([SpyProductTableMap::COL_ID_PRODUCT, SpyProductTableMap::COL_SKU, SpyProductTableMap::COL_FK_PRODUCT_ABSTRACT])
            ->find();

        foreach ($products as $product) {
            $idProduct = (int)$product[SpyProductTableMap::COL_ID_PRODUCT];
            static::$productConcreteIdCache[(string)$product[SpyProductTableMap::COL_SKU]] = $idProduct;
            static::$productAbstractIdsIndexedByIdProduct[$idProduct] = (int)$product[SpyProductTableMap::COL_FK_PRODUCT_ABSTRACT];
        }
    }

    protected function warmUpShipmentTypeCache(): void
    {
        if (static::$shipmentTypeCacheWarmed) {
            return;
        }

        $entities = SpyShipmentTypeQuery::create()->find();

        foreach ($entities as $entity) {
            $shipmentTypeKey = $entity->getKey();

            if ($shipmentTypeKey === null) {
                continue;
            }

            static::$shipmentTypeCache[$shipmentTypeKey] = $entity;
        }

        static::$shipmentTypeCacheWarmed = true;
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

    /**
     * @param array<string, string> $row
     */
    protected function getShipmentTypes(array $row): string
    {
        return trim($row[static::COLUMN_SHIPMENT_TYPES] ?? '');
    }

    protected function canImportSelfServiceContext(): bool
    {
        if (class_exists(SpyProductShipmentTypeQuery::class)) {
            return true;
        }

        return false;
    }
}
