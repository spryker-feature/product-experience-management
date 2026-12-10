<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;

interface CategoryValidationResultBuilderInterface
{
    public const string ERROR_MESSAGE_REQUIRED = 'Column \'%s\' has no value for this row. This column cannot be empty, provide a value and try again.';

    /**
     * @param array<string> $errorMessages
     */
    public function createImportRowValidationCollection(int $rowNumber, array $errorMessages): ImportRowValidationCollectionTransfer;

    /**
     * @param array<\Generated\Shared\Transfer\ImportRowValidationCollectionTransfer> $validationResults
     */
    public function mergeImportRowValidationCollections(array $validationResults): ImportRowValidationCollectionTransfer;
}
