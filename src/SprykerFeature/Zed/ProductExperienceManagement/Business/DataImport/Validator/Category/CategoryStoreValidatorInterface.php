<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;

interface CategoryStoreValidatorInterface
{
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
    ): ImportRowValidationCollectionTransfer;
}
