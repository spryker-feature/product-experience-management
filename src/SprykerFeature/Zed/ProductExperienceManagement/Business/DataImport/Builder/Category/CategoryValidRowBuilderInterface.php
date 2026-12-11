<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category;

interface CategoryValidRowBuilderInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, string> $storeNamesIndexedById
     *
     * @return array<string, mixed>
     */
    public function buildValidRow(array $row, array $categoriesIndexedByKey, array $validRowsIndexedByKey, array $storeNamesIndexedById): array;
}
