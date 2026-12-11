<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;

class CategoryValidationBatchReader implements CategoryValidationBatchReaderInterface
{
    public function __construct(
        protected CategoryReaderInterface $categoryReader,
        protected CategoryTreeReaderInterface $categoryTreeReader,
        protected CategoryRowReaderInterface $categoryRowReader,
    ) {
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string, \Generated\Shared\Transfer\CategoryTransfer>
     */
    public function getCategoriesIndexedByCategoryKey(array $rows): array
    {
        return $this->categoryReader->getCategoriesIndexedByCategoryKey($this->categoryRowReader->collectCategoryKeys($rows));
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int, array<string>>
     */
    public function getAscendantCategoryKeysGroupedByIdCategoryNode(array $categoriesIndexedByKey): array
    {
        return $this->categoryTreeReader->getAscendantCategoryKeysGroupedByIdCategoryNode($this->collectMainNodeIds($categoriesIndexedByKey));
    }

    public function findRootCategoryKey(): ?string
    {
        return $this->categoryTreeReader->findRootCategoryKey();
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int, array<int, array<string>>>
     */
    public function getSiblingNamesGroupedByIdParentCategoryNode(array $rows, array $categoriesIndexedByKey): array
    {
        return $this->categoryTreeReader->getSiblingNamesGroupedByIdParentCategoryNode($this->collectParentCategoryNodeIds($rows, $categoriesIndexedByKey));
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    protected function collectMainNodeIds(array $categoriesIndexedByKey): array
    {
        $categoryNodeIds = [];

        foreach ($categoriesIndexedByKey as $categoryTransfer) {
            $idCategoryNode = $categoryTransfer->getCategoryNode()?->getIdCategoryNode();

            if ($idCategoryNode !== null) {
                $categoryNodeIds[] = $idCategoryNode;
            }
        }

        return $categoryNodeIds;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    protected function collectParentCategoryNodeIds(array $rows, array $categoriesIndexedByKey): array
    {
        $parentCategoryNodeIds = [];

        foreach ($rows as $row) {
            $lowerCaseParentKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE));
            $categoryTransfer = $categoriesIndexedByKey[$this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE))] ?? null;
            $idParentCategoryNode = $lowerCaseParentKey === ''
                ? $categoryTransfer?->getParentCategoryNode()?->getIdCategoryNode()
                : ($categoriesIndexedByKey[$lowerCaseParentKey] ?? null)?->getCategoryNode()?->getIdCategoryNode();

            if ($idParentCategoryNode !== null) {
                $parentCategoryNodeIds[$idParentCategoryNode] = $idParentCategoryNode;
            }
        }

        return array_values($parentCategoryNodeIds);
    }
}
