<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;

class ProductValidationStep extends AbstractProductImportStep
{
    protected const string ERROR_MESSAGE_ABSTRACT_ROW_REJECTED = 'Abstract product \'%s\' is not imported because its row %d has errors. Fix that row and try again.';

    /**
     * @param array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface> $productRowValidators
     * @param array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface> $productBatchValidators
     */
    public function __construct(
        protected array $productRowValidators,
        protected array $productBatchValidators,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        $importStepResponseTransfer = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $rows = $importStepRequestTransfer->getRows();

        $this->removeRejectedRows($this->productRowValidators, $importStepRequestTransfer, $importStepResponseTransfer);
        $this->removeConcreteRowsOfRejectedAbstractRows(array_diff_key($rows, $importStepRequestTransfer->getRows()), $importStepRequestTransfer, $importStepResponseTransfer);

        foreach ($this->productBatchValidators as $productBatchValidator) {
            $this->removeRejectedRows([$productBatchValidator], $importStepRequestTransfer, $importStepResponseTransfer);
            $this->removeConcreteRowsOfRejectedAbstractRows(array_diff_key($rows, $importStepRequestTransfer->getRows()), $importStepRequestTransfer, $importStepResponseTransfer);
        }

        return $importStepResponseTransfer;
    }

    /**
     * @param array<int, array<string, string>> $rejectedRows
     */
    protected function removeConcreteRowsOfRejectedAbstractRows(
        array $rejectedRows,
        ImportStepRequestTransfer $importStepRequestTransfer,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): void {
        $isSimpleProductImport = $this->isSimpleProductImport($importStepRequestTransfer);
        $rejectedRowNumbersIndexedByLowerCaseAbstractSku = [];

        foreach ($rejectedRows as $rowNumber => $row) {
            $lowerCaseAbstractSku = mb_strtolower($this->getAbstractSku($row));

            if ($lowerCaseAbstractSku === '' || !$this->isAbstractRow($row, $isSimpleProductImport)) {
                continue;
            }

            $rejectedRowNumbersIndexedByLowerCaseAbstractSku[$lowerCaseAbstractSku] ??= $rowNumber;
        }

        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();

        foreach ($rows as $rowNumber => $row) {
            $rejectedRowNumber = $rejectedRowNumbersIndexedByLowerCaseAbstractSku[mb_strtolower($this->getAbstractSku($row))] ?? null;

            if ($rejectedRowNumber === null || $this->isAbstractRow($row, $isSimpleProductImport)) {
                continue;
            }

            $importStepResponseTransfer->setIsSuccessful(false);
            $importStepResponseTransfer->addError($this->createImportStepError($rowNumber, sprintf(static::ERROR_MESSAGE_ABSTRACT_ROW_REJECTED, $this->getAbstractSku($row), $rejectedRowNumber)));
            unset($rows[$rowNumber]);
        }

        $importStepRequestTransfer->setRows($rows);
    }

    /**
     * @param array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface> $productRowValidators
     */
    protected function removeRejectedRows(
        array $productRowValidators,
        ImportStepRequestTransfer $importStepRequestTransfer,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): void {
        $errorMessagesIndexedByRowNumber = [];

        foreach ($productRowValidators as $productRowValidator) {
            foreach ($productRowValidator->validateRows($importStepRequestTransfer) as $rowNumber => $errorMessages) {
                $errorMessagesIndexedByRowNumber[$rowNumber] = array_merge($errorMessagesIndexedByRowNumber[$rowNumber] ?? [], $errorMessages);
            }
        }

        if ($errorMessagesIndexedByRowNumber === []) {
            return;
        }

        $rows = $importStepRequestTransfer->getRows();
        $importStepResponseTransfer->setIsSuccessful(false);

        foreach ($errorMessagesIndexedByRowNumber as $rowNumber => $errorMessages) {
            foreach (array_unique($errorMessages) as $errorMessage) {
                $importStepResponseTransfer->addError($this->createImportStepError($rowNumber, $errorMessage));
            }

            unset($rows[$rowNumber]);
        }

        $importStepRequestTransfer->setRows($rows);
    }
}
