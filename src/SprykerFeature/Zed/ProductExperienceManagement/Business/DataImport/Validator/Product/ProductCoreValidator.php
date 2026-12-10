<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Tax\Persistence\Map\SpyTaxSetTableMap;
use Orm\Zed\Tax\Persistence\SpyTaxSetQuery;
use Spryker\Zed\ProductApproval\Business\ProductApprovalFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class ProductCoreValidator implements ProductRowValidatorInterface
{
    public const string ERROR_MESSAGE_ENUM_VALUE_MISSING = 'Column \'%s\' has no value for this row. Provide a value and try again. Supported values are: %s';

    public const string ERROR_MESSAGE_VALUE_NOT_SUPPORTED = 'The \'%s\' value \'%s\' is not valid. Supported values are: %s.';

    protected const string ERROR_MESSAGE_ATTRIBUTES_NOT_VALID = 'The \'%s\' value \'%s\' is not valid. Attributes should be separated by semicolon “;” and have key=value format. For example: touchscreen=Yes;color=Black';

    /**
     * @see \Spryker\Shared\ProductApproval\ProductApprovalConfig::STATUS_DRAFT
     */
    protected const string PRODUCT_ABSTRACT_STATUS_DRAFT = 'draft';

    public function __construct(
        protected ProductRowReaderInterface $productRowReader,
        protected ProductApprovalFacadeInterface $productApprovalFacade,
        protected ProductExperienceManagementConfig $config,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $isSimpleProductImport = $this->productRowReader->isSimpleProductImport($importStepRequestTransfer);
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $approvalStatuses = array_merge(
            [static::PRODUCT_ABSTRACT_STATUS_DRAFT],
            $this->productApprovalFacade->getApplicableApprovalStatuses(static::PRODUCT_ABSTRACT_STATUS_DRAFT),
        );
        $taxSetNames = $this->getTaxSetNames();
        $errorMessagesIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            $errorMessages = array_merge(
                $this->productRowReader->isAbstractRow($row, $isSimpleProductImport) ? $this->findAbstractErrors($row, $approvalStatuses, $taxSetNames, $propertyNamesInFile) : [],
                $this->productRowReader->isConcreteRow($row) ? $this->findConcreteErrors($row, $propertyNamesInFile) : [],
                $this->findAttributeErrors($row, $propertyNamesInFile),
            );

            if ($errorMessages !== []) {
                $errorMessagesIndexedByRowNumber[$rowNumber] = $errorMessages;
            }
        }

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<string, string> $row
     * @param array<string> $approvalStatuses
     * @param array<string> $taxSetNames
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findAbstractErrors(array $row, array $approvalStatuses, array $taxSetNames, array $propertyNamesInFile): array
    {
        $approvalStatus = $this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_APPROVAL_STATUS);
        $taxSetName = $this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_TAX_SET_NAME);
        $missingAbstractSkuError = sprintf(
            AbstractProductImportStep::ERROR_MESSAGE_VALUE_MISSING,
            $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_ABSTRACT_SKU, $propertyNamesInFile),
        );

        return array_values(array_filter([
            $this->productRowReader->getAbstractSku($row) === '' ? $missingAbstractSkuError : null,
            $this->findEnumValueError(strtolower($approvalStatus), $approvalStatus, $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_APPROVAL_STATUS, $propertyNamesInFile), $approvalStatuses),
            $this->findEnumValueError($taxSetName, $taxSetName, $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_TAX_SET_NAME, $propertyNamesInFile), $taxSetNames),
        ]));
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findConcreteErrors(array $row, array $propertyNamesInFile): array
    {
        $productStatus = $this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_PRODUCT_STATUS);

        $errorMessage = $this->findEnumValueError(
            strtolower($productStatus),
            $productStatus,
            $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_PRODUCT_STATUS, $propertyNamesInFile),
            $this->config->getProductConcreteStatuses(),
        );

        return $errorMessage === null ? [] : [$errorMessage];
    }

    /**
     * @param array<string> $allowedValues
     */
    protected function findEnumValueError(string $value, string $valueInFile, string $fieldName, array $allowedValues): ?string
    {
        if ($value === '') {
            return sprintf(static::ERROR_MESSAGE_ENUM_VALUE_MISSING, $fieldName, implode(', ', $allowedValues));
        }

        if (in_array($value, $allowedValues, true)) {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_VALUE_NOT_SUPPORTED, $fieldName, $valueInFile, implode(', ', $allowedValues));
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findAttributeErrors(array $row, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($row as $column => $value) {
            if (!preg_match(AbstractProductImportStep::ATTRIBUTE_COLUMN_PATTERN, $column) || $this->hasValidAttributeFormat($value)) {
                continue;
            }

            $errorMessages[] = sprintf(static::ERROR_MESSAGE_ATTRIBUTES_NOT_VALID, $this->productRowReader->getFieldName($column, $propertyNamesInFile), $value);
        }

        return $errorMessages;
    }

    protected function hasValidAttributeFormat(string $attributes): bool
    {
        foreach (explode(AbstractProductImportStep::ATTRIBUTE_PAIR_SEPARATOR, $attributes) as $pair) {
            $pair = trim($pair);

            if ($pair !== '' && trim(strstr($pair, AbstractProductImportStep::ATTRIBUTE_KEY_VALUE_SEPARATOR, true) ?: '') === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string>
     */
    protected function getTaxSetNames(): array
    {
        /** @var array<string|null> $taxSetNames */
        $taxSetNames = SpyTaxSetQuery::create()
            ->select([SpyTaxSetTableMap::COL_NAME])
            ->find()
            ->getData();

        return array_values(array_filter($taxSetNames, static fn (?string $taxSetName): bool => $taxSetName !== null));
    }
}
