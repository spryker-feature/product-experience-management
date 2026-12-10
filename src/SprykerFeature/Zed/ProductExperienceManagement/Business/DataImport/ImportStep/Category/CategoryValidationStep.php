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
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryStoreResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryNameValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryParentValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryStoreValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValidationResultBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValueFormatValidatorInterface;

class CategoryValidationStep extends AbstractCategoryImportStep
{
    public function __construct(
        protected CategoryReaderInterface $categoryReader,
        protected CategoryTreeReaderInterface $categoryTreeReader,
        protected CategoryParentValidatorInterface $categoryParentValidator,
        protected CategoryStoreValidatorInterface $categoryStoreValidator,
        protected CategoryValueFormatValidatorInterface $categoryValueFormatValidator,
        protected CategoryNameValidatorInterface $categoryNameValidator,
        protected CategoryValidationResultBuilderInterface $categoryValidationResultBuilder,
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryTreeResolverInterface $categoryTreeResolver,
        protected CategoryStoreResolverInterface $categoryStoreResolver,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $categoriesIndexedByKey = $this->categoryReader->getCategoriesIndexedByCategoryKey($this->categoryRowReader->collectCategoryKeys($rows));
        $ascendantKeysIndexedByIdCategoryNode = $this->categoryTreeReader->getAscendantCategoryKeysGroupedByIdCategoryNode($this->categoryTreeResolver->collectMainNodeIds($categoriesIndexedByKey));
        $rootCategoryKey = $this->categoryTreeReader->findRootCategoryKey();
        $siblingNamesIndexedByParentCategoryNodeId = $this->categoryTreeReader->getSiblingNamesGroupedByIdParentCategoryNode($this->categoryTreeResolver->collectParentCategoryNodeIds($rows, $categoriesIndexedByKey));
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

            $lowerCaseParentKey = $this->categoryTreeResolver->getLowerCaseParentKey($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey);
            /** @var array<string, string> $earlierNames */
            $earlierNames = $validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_NAMES] ?? [];
            $validRowsIndexedByKey[$lowerCaseKey] = [
                CategoryDataSetInterface::VALID_ROW_KEY_CATEGORY_KEY => $categoryKey,
                CategoryDataSetInterface::VALID_ROW_KEY_IS_ROOT => $this->getIsRoot($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey),
                CategoryDataSetInterface::VALID_ROW_KEY_STORES => $this->getCategoryStoreNames($row, $categoriesIndexedByKey, $validRowsIndexedByKey, $this->getStoreNamesIndexedById()),
                CategoryDataSetInterface::VALID_ROW_KEY_PARENT => $lowerCaseParentKey,
                CategoryDataSetInterface::VALID_ROW_KEY_ID_PARENT_NODE => $this->categoryTreeResolver->findIdParentCategoryNode($lowerCaseParentKey, $categoriesIndexedByKey[$lowerCaseKey] ?? null, $categoriesIndexedByKey),
                CategoryDataSetInterface::VALID_ROW_KEY_NAMES => array_filter($this->categoryRowReader->getNamesIndexedByLocaleCode($row)) + $earlierNames,
            ];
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

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string>
     */
    protected function getCategoryStoreNames(array $row, array $categoriesIndexedByKey, array $validRowsIndexedByKey, array $storeNamesIndexedById): array
    {
        $storesCell = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_STORES);

        if ($this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_STORES)) {
            return $this->categoryRowReader->getCellValues($storesCell);
        }

        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE));

        if (isset($validRowsIndexedByKey[$lowerCaseKey])) {
            return $validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_STORES];
        }

        $categoryTransfer = $categoriesIndexedByKey[$lowerCaseKey] ?? null;

        if ($categoryTransfer !== null) {
            return $this->categoryStoreResolver->mapStoreRelationToNames($categoryTransfer, $storeNamesIndexedById);
        }

        $parentCategoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);

        return $parentCategoryKey === '' ? [] : $this->categoryStoreResolver->getParentStoreNames($parentCategoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $storeNamesIndexedById);
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    protected function getIsRoot(array $row, string $lowerCaseKey, array $categoriesIndexedByKey, array $validRowsIndexedByKey): bool
    {
        if ($this->categoryTreeResolver->isRootCategory($lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey)) {
            return true;
        }

        $isNewCategory = !isset($categoriesIndexedByKey[$lowerCaseKey]) && !isset($validRowsIndexedByKey[$lowerCaseKey]);

        return $isNewCategory && $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE) === '';
    }
}
