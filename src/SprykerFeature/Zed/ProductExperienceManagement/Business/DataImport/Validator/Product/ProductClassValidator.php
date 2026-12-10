<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\SelfServicePortal\Persistence\Map\SpyProductClassTableMap;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductClassQuery;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductToProductClassQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductClassValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_PRODUCT_CLASS_NOT_FOUND = 'The value \'%s\' in field \'%s\' is not valid because the product class does not exist. Expected: an existing product class key. Please update the value.';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        if (!class_exists(SpyProductClassQuery::class) || !class_exists(SpyProductToProductClassQuery::class)) {
            return [];
        }

        $fieldName = $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_PRODUCT_CLASSES, $importStepRequestTransfer->getPropertyNamesInFile());
        $classKeysIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            $classKeysIndexedByRowNumber[$rowNumber] = $this->productRowReader->getListValues($this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_PRODUCT_CLASSES));
        }

        $classKeysIndexedByLowerCaseKey = $this->getExistingClassKeysIndexedByLowerCaseKey(array_filter($classKeysIndexedByRowNumber));
        $errorMessagesIndexedByRowNumber = [];

        foreach (array_filter($classKeysIndexedByRowNumber) as $rowNumber => $classKeys) {
            foreach ($classKeys as $classKey) {
                if (!isset($classKeysIndexedByLowerCaseKey[mb_strtolower($classKey)])) {
                    $errorMessagesIndexedByRowNumber[$rowNumber][] = sprintf(static::ERROR_MESSAGE_PRODUCT_CLASS_NOT_FOUND, $classKey, $fieldName);
                }
            }
        }

        $importStepRequestTransfer->setRows($this->productRowReader->replaceWithStoredValues(
            $importStepRequestTransfer->getRows(),
            array_keys($classKeysIndexedByRowNumber),
            AbstractProductImportStep::COLUMN_PRODUCT_CLASSES,
            $classKeysIndexedByLowerCaseKey,
        ));

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<int, array<string>> $classKeysIndexedByRowNumber
     *
     * @return array<string, string>
     */
    protected function getExistingClassKeysIndexedByLowerCaseKey(array $classKeysIndexedByRowNumber): array
    {
        $classKeys = array_unique(array_merge([], ...array_values($classKeysIndexedByRowNumber)));

        if ($classKeys === []) {
            return [];
        }

        /** @var array<string> $existingClassKeys */
        $existingClassKeys = SpyProductClassQuery::create()
            ->filterByKey_In(array_values($classKeys))
            ->select([SpyProductClassTableMap::COL_KEY])
            ->find()
            ->getData();

        return array_combine(array_map(mb_strtolower(...), $existingClassKeys), $existingClassKeys);
    }
}
