<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;

class ProductAbstractPriceStep extends AbstractProductImportPriceStep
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

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $this->isSimpleProductImport($importStepRequestTransfer))) {
                continue;
            }

            $priceTypeNames = $this->parsePriceTypeNames($row);

            if ($priceTypeNames === []) {
                continue;
            }

            $this->upsertPriceProducts($priceTypeNames, $this->getAbstractSku($row));
        }

        $this->commit();

        return $response;
    }

    /**
     * @param array<string> $priceTypeNames
     */
    protected function upsertPriceProducts(array $priceTypeNames, string $abstractSku): void
    {
        $idProductAbstract = $this->findProductAbstractId($abstractSku);

        if ($idProductAbstract === null) {
            return;
        }

        foreach ($priceTypeNames as $priceTypeName) {
            $priceTypeEntity = $this->findPriceType($priceTypeName);

            if ($priceTypeEntity === null) {
                continue;
            }

            $this->upsertPriceProductEntity(SpyPriceProductQuery::create()
                ->filterByFkPriceType($priceTypeEntity->getIdPriceType())
                ->filterByFkProductAbstract($idProductAbstract));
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
}
