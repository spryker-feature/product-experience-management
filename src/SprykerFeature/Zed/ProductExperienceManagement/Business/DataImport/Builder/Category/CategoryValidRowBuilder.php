<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category;

use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryStoreResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;

class CategoryValidRowBuilder implements CategoryValidRowBuilderInterface
{
    public function __construct(
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryTreeResolverInterface $categoryTreeResolver,
        protected CategoryStoreResolverInterface $categoryStoreResolver,
    ) {
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string, mixed>
     */
    public function buildValidRow(array $row, array $categoriesIndexedByKey, array $validRowsIndexedByKey, array $storeNamesIndexedById): array
    {
        $categoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE);
        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($categoryKey);
        $lowerCaseParentKey = $this->categoryTreeResolver->getLowerCaseParentKey($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey);
        /** @var array<string, string> $earlierNames */
        $earlierNames = $validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_NAMES] ?? [];

        return [
            CategoryDataSetInterface::VALID_ROW_KEY_CATEGORY_KEY => $categoryKey,
            CategoryDataSetInterface::VALID_ROW_KEY_IS_ROOT => $this->isRoot($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey),
            CategoryDataSetInterface::VALID_ROW_KEY_STORES => $this->getCategoryStoreNames($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $storeNamesIndexedById),
            CategoryDataSetInterface::VALID_ROW_KEY_PARENT => $lowerCaseParentKey,
            CategoryDataSetInterface::VALID_ROW_KEY_ID_PARENT_NODE => $this->categoryTreeResolver->findIdParentCategoryNode($lowerCaseParentKey, $categoriesIndexedByKey[$lowerCaseKey] ?? null, $categoriesIndexedByKey),
            CategoryDataSetInterface::VALID_ROW_KEY_NAMES => array_filter($this->categoryRowReader->getNamesIndexedByLocaleCode($row)) + $earlierNames,
        ];
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string>
     */
    protected function getCategoryStoreNames(
        array $row,
        string $lowerCaseKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $storeNamesIndexedById
    ): array {
        if ($this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_STORES)) {
            return $this->categoryRowReader->getCellValues($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_STORES));
        }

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
    protected function isRoot(array $row, string $lowerCaseKey, array $categoriesIndexedByKey, array $validRowsIndexedByKey): bool
    {
        if ($this->categoryTreeResolver->isRootCategory($lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey)) {
            return true;
        }

        $isNewCategory = !isset($categoriesIndexedByKey[$lowerCaseKey]) && !isset($validRowsIndexedByKey[$lowerCaseKey]);

        return $isNewCategory && $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE) === '';
    }
}
