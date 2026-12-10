<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;

interface CategoryParentValidatorInterface
{
    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateParents(
        array $row,
        int $rowNumber,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
        array $propertyNamesInFile,
        ?string $rootCategoryKey,
    ): ImportRowValidationCollectionTransfer;
}
