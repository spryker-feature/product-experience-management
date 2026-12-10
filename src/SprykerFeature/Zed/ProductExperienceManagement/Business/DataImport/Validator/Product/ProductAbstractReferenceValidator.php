<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractTableMap;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductAbstractReferenceValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_ABSTRACT_PRODUCT_NOT_FOUND = 'Abstract product \'%s\' does not exist in this import file or in the system. Add it to the file as a separate line or create it outside of this import and try again.';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $abstractSkusIndexedByLowerCaseSku = $this->getKnownAbstractSkusIndexedByLowerCaseSku($rows, $this->productRowReader->isSimpleProductImport($importStepRequestTransfer));
        $missingAbstractSkuError = sprintf(
            AbstractProductImportStep::ERROR_MESSAGE_VALUE_MISSING,
            $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_ABSTRACT_SKU, $importStepRequestTransfer->getPropertyNamesInFile()),
        );
        $errorMessagesIndexedByRowNumber = [];

        foreach ($rows as $rowNumber => $row) {
            $abstractSku = $this->productRowReader->getAbstractSku($row);

            if (!$this->productRowReader->isConcreteRow($row) || isset($abstractSkusIndexedByLowerCaseSku[mb_strtolower($abstractSku)])) {
                continue;
            }

            $errorMessagesIndexedByRowNumber[$rowNumber] = [$abstractSku === '' ? $missingAbstractSkuError : sprintf(static::ERROR_MESSAGE_ABSTRACT_PRODUCT_NOT_FOUND, $abstractSku)];
        }

        $importStepRequestTransfer->setRows($this->productRowReader->replaceWithStoredValues(
            $rows,
            array_keys(array_filter($rows, $this->productRowReader->isConcreteRow(...))),
            AbstractProductImportStep::COLUMN_ABSTRACT_SKU,
            $abstractSkusIndexedByLowerCaseSku,
        ));

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string, string>
     */
    protected function getKnownAbstractSkusIndexedByLowerCaseSku(array $rows, bool $isSimpleProductImport): array
    {
        $abstractSkusIndexedByLowerCaseSku = [];
        $referencedAbstractSkus = [];

        foreach ($rows as $row) {
            $abstractSku = $this->productRowReader->getAbstractSku($row);

            if ($abstractSku === '') {
                continue;
            }

            if ($this->productRowReader->isAbstractRow($row, $isSimpleProductImport)) {
                $abstractSkusIndexedByLowerCaseSku[mb_strtolower($abstractSku)] = $abstractSku;

                continue;
            }

            $referencedAbstractSkus[$abstractSku] = $abstractSku;
        }

        if ($referencedAbstractSkus === []) {
            return $abstractSkusIndexedByLowerCaseSku;
        }

        /** @var array<string> $existingAbstractSkus */
        $existingAbstractSkus = SpyProductAbstractQuery::create()
            ->filterBySku_In(array_values($referencedAbstractSkus))
            ->select([SpyProductAbstractTableMap::COL_SKU])
            ->find()
            ->getData();

        foreach ($existingAbstractSkus as $existingAbstractSku) {
            $abstractSkusIndexedByLowerCaseSku[mb_strtolower($existingAbstractSku)] = $existingAbstractSku;
        }

        return $abstractSkusIndexedByLowerCaseSku;
    }
}
