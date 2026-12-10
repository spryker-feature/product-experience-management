<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category;

use Generated\Shared\Transfer\CategoryTransfer;

interface CategoryStoreResolverInterface
{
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
    ): array;

    /**
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string>
     */
    public function mapStoreRelationToNames(CategoryTransfer $categoryTransfer, array $storeNamesIndexedById): array;

    /**
     * @param array<string, string> $row
     * @param array<string, int> $storeIdsIndexedByName
     *
     * @return array<int>|null
     */
    public function findStoreIds(array $row, array $storeIdsIndexedByName): ?array;
}
