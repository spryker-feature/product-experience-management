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
use Orm\Zed\Product\Persistence\SpyProduct;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\ProductImage\Dependency\ProductImageEvents;

class ProductConcreteImageStep extends AbstractProductImportImageStep
{
    /**
     * @var array<string, \Orm\Zed\Product\Persistence\SpyProduct|null>
     */
    protected static array $productConcreteEntityCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        parent::resetCache();

        static::$productConcreteEntityCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $processedProductEntities = [];
        $this->loadProductConcreteEntities($rows);
        $productIds = array_map(
            static fn (SpyProduct $productConcreteEntity): int => $productConcreteEntity->getIdProduct(),
            array_values(array_filter(static::$productConcreteEntityCache)),
        );
        $this->loadImageSets([], $productIds);

        foreach ($rows as $row) {
            if (!$this->isConcreteRow($row)) {
                continue;
            }

            $imageGroups = $this->productRowReader->getImageGroups($row);

            if ($imageGroups === []) {
                continue;
            }

            $productConcreteEntity = $this->findProductConcreteEntity($this->getConcreteSku($row));

            if ($productConcreteEntity === null) {
                continue;
            }

            $this->upsertImageSets($imageGroups, null, $productConcreteEntity->getIdProduct());
            $processedProductEntities[] = $productConcreteEntity;
        }

        $this->commit();
        $this->addPublishEvents($processedProductEntities, $response);

        return $response;
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function loadProductConcreteEntities(array $rows): void
    {
        $concreteSkus = [];

        foreach ($rows as $row) {
            $concreteSku = $this->getConcreteSku($row);

            if ($this->isConcreteRow($row) && !array_key_exists($concreteSku, static::$productConcreteEntityCache)) {
                $concreteSkus[$concreteSku] = $concreteSku;
                static::$productConcreteEntityCache[$concreteSku] = null;
            }
        }

        if ($concreteSkus === []) {
            return;
        }

        foreach (SpyProductQuery::create()->filterBySku_In(array_values($concreteSkus))->find() as $productConcreteEntity) {
            static::$productConcreteEntityCache[$productConcreteEntity->getSku()] = $productConcreteEntity;
        }
    }

    protected function findProductConcreteEntity(string $concreteSku): ?SpyProduct
    {
        if (!array_key_exists($concreteSku, static::$productConcreteEntityCache)) {
            static::$productConcreteEntityCache[$concreteSku] = SpyProductQuery::create()
                ->filterBySku($concreteSku)
                ->findOne();
        }

        return static::$productConcreteEntityCache[$concreteSku];
    }

    /**
     * @param array<\Orm\Zed\Product\Persistence\SpyProduct> $productConcreteEntities
     */
    protected function addPublishEvents(array $productConcreteEntities, ImportStepResponseTransfer $response): void
    {
        $productAbstractIds = [];
        $productIds = [];

        foreach ($productConcreteEntities as $productConcreteEntity) {
            $productAbstractIds[] = $productConcreteEntity->getFkProductAbstract();
            $productIds[] = $productConcreteEntity->getIdProduct();
        }

        foreach (array_unique($productAbstractIds) as $idProductAbstract) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );

            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductImageEvents::PRODUCT_IMAGE_PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );
        }

        foreach (array_unique($productIds) as $idProduct) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductImageEvents::PRODUCT_IMAGE_PRODUCT_CONCRETE_PUBLISH)->setEntityId($idProduct),
            );
        }
    }
}
