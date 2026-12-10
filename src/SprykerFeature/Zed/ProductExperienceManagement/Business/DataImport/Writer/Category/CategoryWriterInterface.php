<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;

interface CategoryWriterInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     */
    public function validateUrls(
        array $row,
        int $rowNumber,
        ?CategoryTransfer $categoryTransfer,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode
    ): ImportRowValidationCollectionTransfer;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<string, int> $storeIdsIndexedByName
     * @param array<string, int> $templateIdsIndexedByName
     */
    public function createCategory(
        array $row,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $storeIdsIndexedByName,
        array $templateIdsIndexedByName,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): CategoryTransfer;

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<string, int> $storeIdsIndexedByName
     * @param array<string, int> $templateIdsIndexedByName
     */
    public function updateCategory(
        array $row,
        CategoryTransfer $categoryTransfer,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $storeIdsIndexedByName,
        array $templateIdsIndexedByName,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): CategoryTransfer;
}
