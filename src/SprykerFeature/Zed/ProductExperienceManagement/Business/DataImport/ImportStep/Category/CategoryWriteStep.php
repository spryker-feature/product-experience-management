<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryWriterInterface;

class CategoryWriteStep extends AbstractCategoryImportStep
{
    public function __construct(
        protected CategoryReaderInterface $categoryReader,
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryWriterInterface $categoryWriter,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $categoriesIndexedByKey = $this->categoryReader->getCategoriesIndexedByCategoryKey($this->categoryRowReader->collectCategoryKeys($rows));
        $localeIdsIndexedByLocaleCode = $this->getLocaleIdsIndexedByLocaleCode();
        $storeIdsIndexedByName = $this->getStoreIdsIndexedByName();
        $templateIdsIndexedByName = $this->getCategoryTemplateIdsIndexedByName();

        foreach ($rows as $rowNumber => $row) {
            $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE));
            $validationResult = $this->validateRow($row, $rowNumber, $categoriesIndexedByKey, $localeIdsIndexedByLocaleCode, $propertyNamesInFile);

            if (!$validationResult->getIsSuccessful()) {
                $this->addValidationErrors($response, $validationResult);
                unset($rows[$rowNumber]);

                continue;
            }

            $categoriesIndexedByKey[$lowerCaseKey] = isset($categoriesIndexedByKey[$lowerCaseKey])
                ? $this->categoryWriter->updateCategory($row, $categoriesIndexedByKey[$lowerCaseKey], $categoriesIndexedByKey, $localeIdsIndexedByLocaleCode, $storeIdsIndexedByName, $templateIdsIndexedByName, $response)
                : $this->categoryWriter->createCategory($row, $categoriesIndexedByKey, $localeIdsIndexedByLocaleCode, $storeIdsIndexedByName, $templateIdsIndexedByName, $response);
        }

        $importStepRequestTransfer->setRows($rows);

        return $response;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findMissingParentError(array $row, array $categoriesIndexedByKey, array $propertyNamesInFile): ?string
    {
        $parentCategoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);
        $parentKeysIndexedByColumn = $parentCategoryKey === '' ? [] : [[CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE, $parentCategoryKey]];

        foreach ($this->categoryRowReader->getCellValues($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES)) as $additionalParentKey) {
            $parentKeysIndexedByColumn[] = [CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES, $additionalParentKey];
        }

        foreach ($parentKeysIndexedByColumn as [$column, $parentKey]) {
            if (isset($categoriesIndexedByKey[$this->categoryRowReader->lowerCaseCategoryKey($parentKey)])) {
                continue;
            }

            return sprintf('The value \'%s\' in field \'%s\' is not valid because the category does not exist in the shop or above in the file. Expected: an existing category code. Please update the value.', $parentKey, $propertyNamesInFile[$column] ?? $column);
        }

        return null;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<string, string> $propertyNamesInFile
     */
    protected function validateRow(
        array $row,
        int $rowNumber,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $propertyNamesInFile,
    ): ImportRowValidationCollectionTransfer {
        $missingParentErrorMessage = $this->findMissingParentError($row, $categoriesIndexedByKey, $propertyNamesInFile);
        $validationResult = $this->createImportRowValidationCollection($rowNumber, $missingParentErrorMessage === null ? [] : [$missingParentErrorMessage]);

        if (!$validationResult->getIsSuccessful()) {
            return $validationResult;
        }

        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE));

        return $this->categoryWriter->validateUrls($row, $rowNumber, $categoriesIndexedByKey[$lowerCaseKey] ?? null, $categoriesIndexedByKey, $localeIdsIndexedByLocaleCode);
    }
}
