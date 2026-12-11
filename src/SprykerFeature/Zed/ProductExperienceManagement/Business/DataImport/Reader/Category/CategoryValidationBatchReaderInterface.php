<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

interface CategoryValidationBatchReaderInterface
{
    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string, \Generated\Shared\Transfer\CategoryTransfer>
     */
    public function getCategoriesIndexedByCategoryKey(array $rows): array;

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int, array<string>>
     */
    public function getAscendantCategoryKeysGroupedByIdCategoryNode(array $categoriesIndexedByKey): array;

    public function findRootCategoryKey(): ?string;

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     *
     * @return array<int, array<int, array<string>>>
     */
    public function getSiblingNamesGroupedByIdParentCategoryNode(array $rows, array $categoriesIndexedByKey): array;
}
