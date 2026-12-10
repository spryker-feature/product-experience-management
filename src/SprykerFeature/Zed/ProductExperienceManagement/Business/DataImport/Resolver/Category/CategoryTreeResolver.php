<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;

class CategoryTreeResolver implements CategoryTreeResolverInterface
{
    public function __construct(protected CategoryRowReaderInterface $categoryRowReader)
    {
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    public function collectParentCategoryNodeIds(array $rows, array $categoriesIndexedByKey): array
    {
        $parentCategoryNodeIds = [];

        foreach ($rows as $row) {
            $lowerCaseParentKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE));
            $categoryTransfer = $categoriesIndexedByKey[$this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE))] ?? null;
            $idParentCategoryNode = $lowerCaseParentKey === ''
                ? $categoryTransfer?->getParentCategoryNode()?->getIdCategoryNode()
                : $this->findMainNode($categoriesIndexedByKey[$lowerCaseParentKey] ?? null)?->getIdCategoryNode();

            if ($idParentCategoryNode !== null) {
                $parentCategoryNodeIds[$idParentCategoryNode] = $idParentCategoryNode;
            }
        }

        return array_values($parentCategoryNodeIds);
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    public function collectMainNodeIds(array $categoriesIndexedByKey): array
    {
        $categoryNodeIds = [];

        foreach ($categoriesIndexedByKey as $categoryTransfer) {
            $idCategoryNode = $this->findMainNode($categoryTransfer)?->getIdCategoryNode();

            if ($idCategoryNode !== null) {
                $categoryNodeIds[] = $idCategoryNode;
            }
        }

        return $categoryNodeIds;
    }

    public function findMainNode(?CategoryTransfer $categoryTransfer): ?NodeTransfer
    {
        return $categoryTransfer?->getCategoryNode();
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    public function getLowerCaseParentKey(array $row, string $lowerCaseKey, array $categoriesIndexedByKey, array $validRowsIndexedByKey): string
    {
        $parentCategoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);

        if ($parentCategoryKey !== '') {
            return $this->categoryRowReader->lowerCaseCategoryKey($parentCategoryKey);
        }

        if (($validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_PARENT] ?? '') !== '') {
            return $validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_PARENT];
        }

        $categoryTransfer = $categoriesIndexedByKey[$lowerCaseKey] ?? null;

        return $categoryTransfer === null ? '' : $this->findParentKeyOfExistingCategory($categoryTransfer, $categoriesIndexedByKey);
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    public function isRootCategory(string $lowerCaseKey, array $categoriesIndexedByKey, array $validRowsIndexedByKey): bool
    {
        if ($validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_IS_ROOT] ?? false) {
            return true;
        }

        return (bool)($categoriesIndexedByKey[$lowerCaseKey] ?? null)?->getCategoryNode()?->getIsRoot();
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     */
    public function findIdParentCategoryNode(string $lowerCaseParentKey, ?CategoryTransfer $categoryTransfer, array $categoriesIndexedByKey): ?int
    {
        if ($lowerCaseParentKey === '' && $categoryTransfer !== null) {
            return $categoryTransfer->getParentCategoryNode()?->getIdCategoryNode();
        }

        return $this->findMainNode($categoriesIndexedByKey[$lowerCaseParentKey] ?? null)?->getIdCategoryNode();
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     */
    protected function findParentKeyOfExistingCategory(CategoryTransfer $categoryTransfer, array $categoriesIndexedByKey): string
    {
        $idParentCategory = $categoryTransfer->getParentCategoryNode()?->getFkCategory();

        foreach ($categoriesIndexedByKey as $lowerCaseKey => $candidateTransfer) {
            if ($idParentCategory !== null && $candidateTransfer->getIdCategory() === $idParentCategory) {
                return $lowerCaseKey;
            }
        }

        return '';
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     */
    public function findParentCategory(array $row, array $categoriesIndexedByKey): ?CategoryTransfer
    {
        $parentCategoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);

        return $parentCategoryKey === '' ? null : $categoriesIndexedByKey[$this->categoryRowReader->lowerCaseCategoryKey($parentCategoryKey)];
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    public function getExtraParentNodeIds(array $row, array $categoriesIndexedByKey): array
    {
        $extraParentNodeIds = [];

        foreach ($this->categoryRowReader->getCellValues($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES)) as $additionalParentKey) {
            $extraParentNodeIds[] = $categoriesIndexedByKey[$this->categoryRowReader->lowerCaseCategoryKey($additionalParentKey)]->getCategoryNodeOrFail()->getIdCategoryNodeOrFail();
        }

        return $extraParentNodeIds;
    }
}
