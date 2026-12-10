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
use Orm\Zed\Product\Persistence\SpyProductQuery;

class ProductConcretePriceStep extends AbstractProductImportPriceStep
{
    /**
     * @var array<string, int|null>
     */
    protected static array $productConcreteIdCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        parent::resetCache();

        static::$productConcreteIdCache = [];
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
            if (!$this->isConcreteRow($row)) {
                continue;
            }

            $priceTypeNames = $this->parsePriceTypeNames($row);

            if ($priceTypeNames === []) {
                continue;
            }

            $this->upsertPriceProducts($priceTypeNames, $this->getConcreteSku($row));
        }

        $this->commit();

        return $response;
    }

    /**
     * @param array<string> $priceTypeNames
     */
    protected function upsertPriceProducts(array $priceTypeNames, string $concreteSku): void
    {
        $idProduct = $this->findProductConcreteId($concreteSku);

        if ($idProduct === null) {
            return;
        }

        foreach ($priceTypeNames as $priceTypeName) {
            $priceTypeEntity = $this->findPriceType($priceTypeName);

            if ($priceTypeEntity === null) {
                continue;
            }

            $this->upsertPriceProductEntity(SpyPriceProductQuery::create()
                ->filterByFkPriceType($priceTypeEntity->getIdPriceType())
                ->filterByFkProduct($idProduct));
        }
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
}
