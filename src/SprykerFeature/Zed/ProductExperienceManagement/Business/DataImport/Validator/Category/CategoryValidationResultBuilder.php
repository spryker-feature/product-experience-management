<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepErrorTransfer;

class CategoryValidationResultBuilder implements CategoryValidationResultBuilderInterface
{
    /**
     * @param array<string> $errorMessages
     */
    public function createImportRowValidationCollection(int $rowNumber, array $errorMessages): ImportRowValidationCollectionTransfer
    {
        $importRowValidationCollectionTransfer = (new ImportRowValidationCollectionTransfer())->setIsSuccessful($errorMessages === []);

        foreach ($errorMessages as $errorMessage) {
            $importRowValidationCollectionTransfer->addError((new ImportStepErrorTransfer())->setCsvRowNumber($rowNumber)->setErrorMessage($errorMessage));
        }

        return $importRowValidationCollectionTransfer;
    }

    /**
     * @param array<\Generated\Shared\Transfer\ImportRowValidationCollectionTransfer> $validationResults
     */
    public function mergeImportRowValidationCollections(array $validationResults): ImportRowValidationCollectionTransfer
    {
        $mergedValidationResult = (new ImportRowValidationCollectionTransfer())->setIsSuccessful(true);

        foreach ($validationResults as $validationResult) {
            foreach ($validationResult->getErrors() as $importStepErrorTransfer) {
                $mergedValidationResult->setIsSuccessful(false)->addError($importStepErrorTransfer);
            }
        }

        return $mergedValidationResult;
    }
}
