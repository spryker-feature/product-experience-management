<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;

class CategoryStoreResolver implements CategoryStoreResolverInterface
{
    public function __construct(protected CategoryRowReaderInterface $categoryRowReader)
    {
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string>
     */
    public function getParentStoreNames(
        string $parentCategoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $storeNamesIndexedById
    ): array {
        $lowerCaseParentKey = $this->categoryRowReader->lowerCaseCategoryKey($parentCategoryKey);

        if (isset($validRowsIndexedByKey[$lowerCaseParentKey])) {
            return $validRowsIndexedByKey[$lowerCaseParentKey][CategoryDataSetInterface::VALID_ROW_KEY_STORES];
        }

        $parentCategoryTransfer = $categoriesIndexedByKey[$lowerCaseParentKey] ?? null;

        return $parentCategoryTransfer === null ? [] : $this->mapStoreRelationToNames($parentCategoryTransfer, $storeNamesIndexedById);
    }

    /**
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string>
     */
    public function mapStoreRelationToNames(CategoryTransfer $categoryTransfer, array $storeNamesIndexedById): array
    {
        $storeNames = [];

        foreach ($categoryTransfer->getStoreRelation()?->getIdStores() ?? [] as $idStore) {
            if (isset($storeNamesIndexedById[$idStore])) {
                $storeNames[] = $storeNamesIndexedById[$idStore];
            }
        }

        return $storeNames;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $storeIdsIndexedByName
     *
     * @return array<int>|null
     */
    public function findStoreIds(array $row, array $storeIdsIndexedByName): ?array
    {
        if (!$this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_STORES)) {
            return null;
        }

        $storeNames = $this->categoryRowReader->getCellValues($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_STORES));

        $storeIds = [];

        foreach ($storeNames as $storeName) {
            $storeIds[] = $storeIdsIndexedByName[$storeName];
        }

        return $storeIds;
    }
}
