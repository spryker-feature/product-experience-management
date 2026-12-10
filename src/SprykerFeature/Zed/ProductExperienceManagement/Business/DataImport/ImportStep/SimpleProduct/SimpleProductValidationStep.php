<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\SimpleProduct;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractTableMap;
use Orm\Zed\Product\Persistence\Map\SpyProductTableMap;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;

class SimpleProductValidationStep extends AbstractProductImportStep
{
    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $existingConcreteSkusByAbstractSku = $this->findExistingConcreteSkusByAbstractSku($this->collectSkus($rows, static::COLUMN_ABSTRACT_SKU));
        $existingAbstractSkuByConcreteSku = $this->findExistingAbstractSkuByConcreteSku($this->collectSkus($rows, static::COLUMN_CONCRETE_SKU));
        $concreteSkuByAbstractSkuInBatch = [];

        foreach ($rows as $rowNumber => $row) {
            $abstractSku = $this->getAbstractSku($row);
            $concreteSku = $this->getConcreteSku($row);

            if ($abstractSku === '') {
                continue;
            }

            $errorMessage = $this->findEmptyConcreteSkuError($concreteSku, $propertyNamesInFile)
                ?? $this->findBatchDuplicateError($abstractSku, $concreteSku, $concreteSkuByAbstractSkuInBatch[$abstractSku] ?? null, $propertyNamesInFile)
                ?? $this->findOtherConcreteError($abstractSku, $concreteSku, $existingConcreteSkusByAbstractSku[$abstractSku] ?? [], $propertyNamesInFile)
                ?? $this->findForeignConcreteError($abstractSku, $concreteSku, $existingAbstractSkuByConcreteSku[$concreteSku] ?? null, $propertyNamesInFile);

            if ($errorMessage === null) {
                $concreteSkuByAbstractSkuInBatch[$abstractSku] = $concreteSku;

                continue;
            }

            $response->setIsSuccessful(false)->addError($this->createImportStepError($rowNumber, $errorMessage));
            unset($rows[$rowNumber]);
        }

        $importStepRequestTransfer->setRows($rows);

        return $response;
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findEmptyConcreteSkuError(string $concreteSku, array $propertyNamesInFile): ?string
    {
        if ($concreteSku !== '') {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_VALUE_MISSING, $propertyNamesInFile[static::COLUMN_CONCRETE_SKU] ?? static::COLUMN_CONCRETE_SKU);
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findBatchDuplicateError(string $abstractSku, string $concreteSku, ?string $concreteSkuOfEarlierRow, array $propertyNamesInFile): ?string
    {
        if ($concreteSkuOfEarlierRow === null || $concreteSkuOfEarlierRow === $concreteSku) {
            return null;
        }

        return sprintf(
            'The value \'%s\' in field \'%s\' is not valid because an earlier row of this batch imports the same abstract product with the concrete product \'%s\'. Expected: one row per simple product. Please remove the duplicate row.',
            $abstractSku,
            $propertyNamesInFile[static::COLUMN_ABSTRACT_SKU] ?? static::COLUMN_ABSTRACT_SKU,
            $concreteSkuOfEarlierRow,
        );
    }

    /**
     * @param array<string> $existingConcreteSkus
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findOtherConcreteError(string $abstractSku, string $concreteSku, array $existingConcreteSkus, array $propertyNamesInFile): ?string
    {
        $otherConcreteSkus = array_values(array_diff($existingConcreteSkus, [$concreteSku]));

        if ($otherConcreteSkus === []) {
            return null;
        }

        return sprintf(
            'The value \'%s\' in field \'%s\' is not valid because the abstract product already has the concrete product %s and is not a simple product. Expected: an abstract product with exactly one concrete product; use the %s type for this product. Please update the value.',
            $abstractSku,
            $propertyNamesInFile[static::COLUMN_ABSTRACT_SKU] ?? static::COLUMN_ABSTRACT_SKU,
            implode(', ', array_map(static fn (string $sku): string => sprintf('\'%s\'', $sku), $otherConcreteSkus)),
            ProductExperienceManagementConfig::IMPORT_TYPE_PRODUCT_CSV,
        );
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findForeignConcreteError(string $abstractSku, string $concreteSku, ?string $existingAbstractSku, array $propertyNamesInFile): ?string
    {
        if ($existingAbstractSku === null || $existingAbstractSku === $abstractSku) {
            return null;
        }

        return sprintf(
            'The value \'%s\' in field \'%s\' is not valid because the concrete product belongs to the abstract product \'%s\'. Expected: a concrete SKU that is free or belongs to \'%s\'. Please update the value.',
            $concreteSku,
            $propertyNamesInFile[static::COLUMN_CONCRETE_SKU] ?? static::COLUMN_CONCRETE_SKU,
            $existingAbstractSku,
            $abstractSku,
        );
    }

    /**
     * @param array<string> $abstractSkus
     *
     * @return array<string, array<string>> Concrete SKUs the abstract products of the batch already have
     */
    protected function findExistingConcreteSkusByAbstractSku(array $abstractSkus): array
    {
        if ($abstractSkus === []) {
            return [];
        }

        $productQuery = SpyProductQuery::create()
            ->useSpyProductAbstractQuery()
                ->filterBySku_In($abstractSkus)
            ->endUse();
        $concreteSkusByAbstractSku = [];

        foreach ($this->selectSkuPairs($productQuery) as [$abstractSku, $concreteSku]) {
            $concreteSkusByAbstractSku[$abstractSku][] = $concreteSku;
        }

        return $concreteSkusByAbstractSku;
    }

    /**
     * @param array<string> $concreteSkus
     *
     * @return array<string, string> Abstract SKU of every concrete product of the batch that already exists
     */
    protected function findExistingAbstractSkuByConcreteSku(array $concreteSkus): array
    {
        if ($concreteSkus === []) {
            return [];
        }

        $productQuery = SpyProductQuery::create()
            ->filterBySku_In($concreteSkus)
            ->useSpyProductAbstractQuery()
            ->endUse();
        $abstractSkuByConcreteSku = [];

        foreach ($this->selectSkuPairs($productQuery) as [$abstractSku, $concreteSku]) {
            $abstractSkuByConcreteSku[$concreteSku] = $abstractSku;
        }

        return $abstractSkuByConcreteSku;
    }

    /**
     * @return array<array{0: string, 1: string}> Pairs of abstract SKU and concrete SKU
     */
    protected function selectSkuPairs(ModelCriteria $productQuery): array
    {
        $productSkuRows = $productQuery
            ->select([SpyProductAbstractTableMap::COL_SKU, SpyProductTableMap::COL_SKU])
            ->orderBy(SpyProductTableMap::COL_ID_PRODUCT)
            ->find();
        $skuPairs = [];

        foreach ($productSkuRows as $productSkuRow) {
            $skuPairs[] = [(string)$productSkuRow[SpyProductAbstractTableMap::COL_SKU], (string)$productSkuRow[SpyProductTableMap::COL_SKU]];
        }

        return $skuPairs;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    protected function collectSkus(array $rows, string $column): array
    {
        $skus = [];

        foreach ($rows as $row) {
            $sku = trim($row[$column] ?? '');

            if ($sku !== '') {
                $skus[$sku] = $sku;
            }
        }

        return array_values($skus);
    }
}
