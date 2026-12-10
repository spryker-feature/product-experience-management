<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryStoreResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;

class CategoryStoreValidator implements CategoryStoreValidatorInterface
{
    public function __construct(
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryTreeResolverInterface $categoryTreeResolver,
        protected CategoryStoreResolverInterface $categoryStoreResolver,
        protected CategoryValidationResultBuilderInterface $categoryValidationResultBuilder,
    ) {
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<string, int> $storeIdsIndexedByName
     * @param array<int, string> $storeNamesIndexedById
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateStores(
        array $row,
        int $rowNumber,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $storeIdsIndexedByName,
        array $storeNamesIndexedById,
        array $propertyNamesInFile,
        bool $hasValidParent,
    ): ImportRowValidationCollectionTransfer {
        return $this->categoryValidationResultBuilder->createImportRowValidationCollection(
            $rowNumber,
            $this->findStoreErrors($row, $categoriesIndexedByKey, $validRowsIndexedByKey, $storeIdsIndexedByName, $storeNamesIndexedById, $propertyNamesInFile, $hasValidParent),
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<string, int> $storeIdsIndexedByName
     * @param array<int, string> $storeNamesIndexedById
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findStoreErrors(
        array $row,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $storeIdsIndexedByName,
        array $storeNamesIndexedById,
        array $propertyNamesInFile,
        bool $hasValidParent,
    ): array {
        $storesCell = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_STORES);
        $fieldName = $propertyNamesInFile[CategoryDataSetInterface::COLUMN_STORES] ?? CategoryDataSetInterface::COLUMN_STORES;

        if ($storesCell === '') {
            return [];
        }

        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE));
        $parentStoreNamesIndexedByKey = $hasValidParent ? $this->getParentStoreNamesIndexedByParentKey($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $storeNamesIndexedById) : [];
        $errorMessages = [];
        $parentCategoryKey = (string)array_key_first($parentStoreNamesIndexedByKey);
        $parentStoreNames = $parentStoreNamesIndexedByKey === [] ? null : $parentStoreNamesIndexedByKey[$parentCategoryKey];

        foreach ($this->categoryRowReader->getCellValues($storesCell) as $storeName) {
            if (!isset($storeIdsIndexedByName[$storeName])) {
                $errorMessages[] = sprintf('The value \'%s\' in field \'%s\' is not valid because the store \'%s\' does not exist. Expected: store names separated by \';\': %s. Please update the value.', $storesCell, $fieldName, $storeName, implode(', ', array_keys($storeIdsIndexedByName)));

                continue;
            }

            if ($parentStoreNames !== null && !in_array($storeName, $parentStoreNames, true)) {
                $errorMessages[] = sprintf('The value \'%s\' in field \'%s\' is not valid because the parent category \'%s\' is not assigned to the store \'%s\'. Expected: stores of the parent category. Please update the value.', $storesCell, $fieldName, $parentCategoryKey, $storeName);
            }
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string, array<string>>
     */
    protected function getParentStoreNamesIndexedByParentKey(
        array $row,
        string $lowerCaseKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $storeNamesIndexedById
    ): array {
        $parentCategoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);

        if ($parentCategoryKey === '') {
            $parentCategoryKey = $this->categoryTreeResolver->getLowerCaseParentKey($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey);
        }

        if ($parentCategoryKey !== '') {
            return [$parentCategoryKey => $this->categoryStoreResolver->getParentStoreNames($parentCategoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $storeNamesIndexedById)];
        }

        $shopParentCategoryTransfer = ($categoriesIndexedByKey[$lowerCaseKey] ?? null)?->getParentCategoryNode()?->getCategory();

        if ($shopParentCategoryTransfer === null) {
            return [];
        }

        return [$shopParentCategoryTransfer->getCategoryKeyOrFail() => $this->categoryStoreResolver->mapStoreRelationToNames($shopParentCategoryTransfer, $storeNamesIndexedById)];
    }
}
