<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductCategoryValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_CATEGORY_NOT_FOUND = 'The \'%s\' \'%s\' does not exist in the system. Provide a valid category key. Category names are not supported.';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $isSimpleProductImport = $this->productRowReader->isSimpleProductImport($importStepRequestTransfer);
        $fieldName = $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_CATEGORIES, $importStepRequestTransfer->getPropertyNamesInFile());
        $categoryKeysIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            if ($this->productRowReader->isAbstractRow($row, $isSimpleProductImport)) {
                $categoryKeysIndexedByRowNumber[$rowNumber] = $this->productRowReader->getListValues($this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_CATEGORIES));
            }
        }

        $categoryKeysIndexedByLowerCaseKey = $this->getExistingCategoryKeysIndexedByLowerCaseKey(array_filter($categoryKeysIndexedByRowNumber));
        $errorMessagesIndexedByRowNumber = [];

        foreach (array_filter($categoryKeysIndexedByRowNumber) as $rowNumber => $categoryKeys) {
            foreach ($categoryKeys as $categoryKey) {
                if (!isset($categoryKeysIndexedByLowerCaseKey[mb_strtolower($categoryKey)])) {
                    $errorMessagesIndexedByRowNumber[$rowNumber][] = sprintf(static::ERROR_MESSAGE_CATEGORY_NOT_FOUND, $fieldName, $categoryKey);
                }
            }
        }

        $importStepRequestTransfer->setRows($this->productRowReader->replaceWithStoredValues(
            $importStepRequestTransfer->getRows(),
            array_keys($categoryKeysIndexedByRowNumber),
            AbstractProductImportStep::COLUMN_CATEGORIES,
            $categoryKeysIndexedByLowerCaseKey,
        ));

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<int, array<string>> $categoryKeysIndexedByRowNumber
     *
     * @return array<string, string>
     */
    protected function getExistingCategoryKeysIndexedByLowerCaseKey(array $categoryKeysIndexedByRowNumber): array
    {
        $categoryKeys = array_unique(array_merge([], ...array_values($categoryKeysIndexedByRowNumber)));

        if ($categoryKeys === []) {
            return [];
        }

        /** @var array<string> $existingCategoryKeys */
        $existingCategoryKeys = SpyCategoryQuery::create()
            ->filterByCategoryKey_In(array_values($categoryKeys))
            ->select([SpyCategoryTableMap::COL_CATEGORY_KEY])
            ->find()
            ->getData();

        return array_combine(array_map(mb_strtolower(...), $existingCategoryKeys), $existingCategoryKeys);
    }
}
