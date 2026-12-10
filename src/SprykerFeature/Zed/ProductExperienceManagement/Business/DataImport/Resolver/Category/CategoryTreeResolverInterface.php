<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\NodeTransfer;

interface CategoryTreeResolverInterface
{
    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    public function collectParentCategoryNodeIds(array $rows, array $categoriesIndexedByKey): array;

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    public function collectMainNodeIds(array $categoriesIndexedByKey): array;

    public function findMainNode(?CategoryTransfer $categoryTransfer): ?NodeTransfer;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    public function getLowerCaseParentKey(array $row, string $lowerCaseKey, array $categoriesIndexedByKey, array $validRowsIndexedByKey): string;

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    public function isRootCategory(string $lowerCaseKey, array $categoriesIndexedByKey, array $validRowsIndexedByKey): bool;

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     */
    public function findIdParentCategoryNode(string $lowerCaseParentKey, ?CategoryTransfer $categoryTransfer, array $categoriesIndexedByKey): ?int;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     */
    public function findParentCategory(array $row, array $categoriesIndexedByKey): ?CategoryTransfer;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int>
     */
    public function getExtraParentNodeIds(array $row, array $categoriesIndexedByKey): array;
}
