<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;

interface CategoryValueFormatValidatorInterface
{
    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateKey(string $categoryKey, int $rowNumber, array $propertyNamesInFile): ImportRowValidationCollectionTransfer;

    /**
     * @param array<string, string> $row
     * @param array<string, int> $templateIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateCells(
        array $row,
        int $rowNumber,
        bool $isNewCategory,
        array $templateIdsIndexedByName,
        array $propertyNamesInFile
    ): ImportRowValidationCollectionTransfer;
}
