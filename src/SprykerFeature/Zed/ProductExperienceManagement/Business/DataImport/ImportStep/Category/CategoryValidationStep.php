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
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryValidRowBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryValidationBatchReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryNameValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryParentValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryStoreValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValidationResultBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValueFormatValidatorInterface;

class CategoryValidationStep extends AbstractCategoryImportStep
{
    public function __construct(
        protected CategoryReaderInterface $categoryReader,
        protected CategoryValidationBatchReaderInterface $categoryValidationBatchReader,
        protected CategoryParentValidatorInterface $categoryParentValidator,
        protected CategoryStoreValidatorInterface $categoryStoreValidator,
        protected CategoryValueFormatValidatorInterface $categoryValueFormatValidator,
        protected CategoryNameValidatorInterface $categoryNameValidator,
        protected CategoryValidationResultBuilderInterface $categoryValidationResultBuilder,
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryValidRowBuilderInterface $categoryValidRowBuilder,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $categoriesIndexedByKey = $this->categoryValidationBatchReader->getCategoriesIndexedByCategoryKey($rows);
        $ascendantKeysIndexedByIdCategoryNode = $this->categoryValidationBatchReader->getAscendantCategoryKeysGroupedByIdCategoryNode($categoriesIndexedByKey);
        $rootCategoryKey = $this->categoryValidationBatchReader->findRootCategoryKey();
        $siblingNamesIndexedByParentCategoryNodeId = $this->categoryValidationBatchReader->getSiblingNamesGroupedByIdParentCategoryNode($rows, $categoriesIndexedByKey);
        $validRowsIndexedByKey = [];

        foreach ($rows as $rowNumber => $row) {
            $categoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE);
            $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($categoryKey);
            $validationResult = $this->validateRow($row, $rowNumber, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode, $rootCategoryKey, $siblingNamesIndexedByParentCategoryNodeId, $propertyNamesInFile);

            if (!$validationResult->getIsSuccessful()) {
                $this->addValidationErrors($response, $validationResult);
                unset($rows[$rowNumber]);

                continue;
            }

            $validRowsIndexedByKey[$lowerCaseKey] = $this->categoryValidRowBuilder->buildValidRow($row, $categoriesIndexedByKey, $validRowsIndexedByKey, $this->getStoreNamesIndexedById());
        }

        $importStepRequestTransfer->setRows($rows);

        return $response;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     * @param array<int, array<int, array<string>>> $siblingNamesIndexedByParentCategoryNodeId
     * @param array<string, string> $propertyNamesInFile
     */
    protected function validateRow(
        array $row,
        int $rowNumber,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
        ?string $rootCategoryKey,
        array $siblingNamesIndexedByParentCategoryNodeId,
        array $propertyNamesInFile
    ): ImportRowValidationCollectionTransfer {
        $categoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE);
        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($categoryKey);
        $isNewCategory = !isset($categoriesIndexedByKey[$lowerCaseKey]) && !isset($validRowsIndexedByKey[$lowerCaseKey]);
        $keyValidationResult = $this->categoryValueFormatValidator->validateKey($categoryKey, $rowNumber, $propertyNamesInFile);
        $cellValidationResult = $this->categoryValueFormatValidator->validateCells($row, $rowNumber, $isNewCategory, $this->getCategoryTemplateIdsIndexedByName(), $propertyNamesInFile);

        if (!$keyValidationResult->getIsSuccessful()) {
            return $this->categoryValidationResultBuilder->mergeImportRowValidationCollections([$keyValidationResult, $cellValidationResult]);
        }

        $parentValidationResult = $this->categoryParentValidator->validateParents($row, $rowNumber, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode, $propertyNamesInFile, $rootCategoryKey);
        $hasValidParent = $parentValidationResult->getIsSuccessful() === true;

        return $this->categoryValidationResultBuilder->mergeImportRowValidationCollections([
            $parentValidationResult,
            $this->categoryStoreValidator->validateStores($row, $rowNumber, $categoriesIndexedByKey, $validRowsIndexedByKey, $this->getStoreIdsIndexedByName(), $this->getStoreNamesIndexedById(), $propertyNamesInFile, $hasValidParent),
            $cellValidationResult,
            $this->categoryNameValidator->validateNames($row, $rowNumber, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $this->getLocaleIdsIndexedByLocaleCode(), $siblingNamesIndexedByParentCategoryNodeId, $propertyNamesInFile, $hasValidParent),
        ]);
    }
}
