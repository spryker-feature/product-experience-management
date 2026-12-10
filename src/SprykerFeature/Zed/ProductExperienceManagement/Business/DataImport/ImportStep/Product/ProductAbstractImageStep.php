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
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractTableMap;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\ProductImage\Dependency\ProductImageEvents;

class ProductAbstractImageStep extends AbstractProductImportImageStep
{
    /**
     * @var array<string, int|null>
     */
    protected static array $productAbstractIdCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        parent::resetCache();

        static::$productAbstractIdCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $processedProductAbstractIds = [];
        $isSimpleProductImport = $this->isSimpleProductImport($importStepRequestTransfer);
        $this->loadProductAbstractIds($rows, $isSimpleProductImport);
        $this->loadImageSets(array_values(array_filter(static::$productAbstractIdCache)), []);

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $isSimpleProductImport)) {
                continue;
            }

            $imageGroups = $this->productRowReader->getImageGroups($row);

            if ($imageGroups === []) {
                continue;
            }

            $idProductAbstract = $this->findProductAbstractId($this->getAbstractSku($row));

            if ($idProductAbstract === null) {
                continue;
            }

            $this->upsertImageSets($imageGroups, $idProductAbstract, null);
            $processedProductAbstractIds[] = $idProductAbstract;
        }

        $this->commit();
        $this->addPublishEvents($processedProductAbstractIds, $response);

        return $response;
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function loadProductAbstractIds(array $rows, bool $isSimpleProductImport): void
    {
        $abstractSkus = [];

        foreach ($rows as $row) {
            $abstractSku = $this->getAbstractSku($row);

            $isUnknownSku = $abstractSku !== '' && !array_key_exists($abstractSku, static::$productAbstractIdCache);

            if ($isUnknownSku && $this->isAbstractRow($row, $isSimpleProductImport)) {
                $abstractSkus[$abstractSku] = $abstractSku;
                static::$productAbstractIdCache[$abstractSku] = null;
            }
        }

        if ($abstractSkus === []) {
            return;
        }

        $productAbstracts = SpyProductAbstractQuery::create()
            ->filterBySku_In(array_values($abstractSkus))
            ->select([SpyProductAbstractTableMap::COL_ID_PRODUCT_ABSTRACT, SpyProductAbstractTableMap::COL_SKU])
            ->find();

        foreach ($productAbstracts as $productAbstract) {
            $abstractSku = (string)$productAbstract[SpyProductAbstractTableMap::COL_SKU];
            static::$productAbstractIdCache[$abstractSku] = (int)$productAbstract[SpyProductAbstractTableMap::COL_ID_PRODUCT_ABSTRACT];
        }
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

    /**
     * @param array<int|null> $productAbstractIds
     */
    protected function addPublishEvents(array $productAbstractIds, ImportStepResponseTransfer $response): void
    {
        foreach (array_unique(array_filter($productAbstractIds)) as $idProductAbstract) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );

            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductImageEvents::PRODUCT_IMAGE_PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );
        }
    }
}
