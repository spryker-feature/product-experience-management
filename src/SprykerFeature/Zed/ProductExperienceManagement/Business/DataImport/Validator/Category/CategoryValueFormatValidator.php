<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;

class CategoryValueFormatValidator implements CategoryValueFormatValidatorInterface
{
    protected const string ERROR_MESSAGE_REQUIRED_WITH_SUPPORTED_VALUES = 'Column \'%s\' has no value for this row. Provide a value and try again. Supported values are: %s';

    protected const int CATEGORY_KEY_MAX_LENGTH = 255;

    protected const string WHOLE_NUMBER_PATTERN = '/^-?\d+$/';

    /**
     * @var array<string>
     */
    protected const array URL_SCHEMES = ['http', 'https'];

    public function __construct(
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryValidationResultBuilderInterface $categoryValidationResultBuilder,
    ) {
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateKey(string $categoryKey, int $rowNumber, array $propertyNamesInFile): ImportRowValidationCollectionTransfer
    {
        $keyErrorMessage = $this->findKeyError($categoryKey, $propertyNamesInFile);

        return $this->categoryValidationResultBuilder->createImportRowValidationCollection($rowNumber, $keyErrorMessage === null ? [] : [$keyErrorMessage]);
    }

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
    ): ImportRowValidationCollectionTransfer {
        return $this->categoryValidationResultBuilder->createImportRowValidationCollection($rowNumber, $this->findCellErrors($row, $isNewCategory, $templateIdsIndexedByName, $propertyNamesInFile));
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $templateIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findCellErrors(array $row, bool $isNewCategory, array $templateIdsIndexedByName, array $propertyNamesInFile): array
    {
        return array_values(array_filter([
            $this->findTemplateError($row, $isNewCategory, $templateIdsIndexedByName, $propertyNamesInFile),
            ...$this->findFlagErrors($row, $propertyNamesInFile),
            $this->findSortOrderError($row, $propertyNamesInFile),
            ...$this->findImageUrlErrors($row, $propertyNamesInFile),
        ]));
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $templateIdsIndexedByName
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findTemplateError(array $row, bool $isNewCategory, array $templateIdsIndexedByName, array $propertyNamesInFile): ?string
    {
        $templateName = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_TEMPLATE);
        $fieldName = $propertyNamesInFile[CategoryDataSetInterface::COLUMN_TEMPLATE] ?? CategoryDataSetInterface::COLUMN_TEMPLATE;
        if ($templateName === '' && $this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_TEMPLATE)) {
            return sprintf(static::ERROR_MESSAGE_REQUIRED_WITH_SUPPORTED_VALUES, $fieldName, implode(', ', array_keys($templateIdsIndexedByName)));
        }

        if ($templateName === '') {
            return $isNewCategory && !isset($templateIdsIndexedByName[CategoryReaderInterface::CATEGORY_TEMPLATE_DEFAULT])
                ? sprintf('The value \'\' in field \'%s\' is not valid because the shop has no default template \'%s\'. Expected: one of %s. Please update the value.', $fieldName, CategoryReaderInterface::CATEGORY_TEMPLATE_DEFAULT, implode(', ', array_keys($templateIdsIndexedByName)))
                : null;
        }

        if (isset($templateIdsIndexedByName[$templateName])) {
            return null;
        }

        return sprintf(
            'The value \'%s\' in field \'%s\' is not valid because the template does not exist. Expected: one of %s. Please update the value.',
            $templateName,
            $fieldName,
            implode(', ', array_keys($templateIdsIndexedByName)),
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findFlagErrors(array $row, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach (CategoryDataSetInterface::FLAG_COLUMNS as $column) {
            $value = $this->categoryRowReader->getCellValue($row, $column);
            $fieldName = $propertyNamesInFile[$column] ?? $column;

            if ($value === '' && $this->categoryRowReader->hasColumn($row, $column)) {
                $errorMessages[] = sprintf(CategoryValidationResultBuilderInterface::ERROR_MESSAGE_REQUIRED, $fieldName);

                continue;
            }

            if ($value === '' || $this->isFlag($value)) {
                continue;
            }

            $errorMessages[] = sprintf('The value \'%s\' in field \'%s\' is not valid because it is not a flag. Expected: yes or no. Please update the value.', $value, $fieldName);
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findSortOrderError(array $row, array $propertyNamesInFile): ?string
    {
        $sortOrder = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_SORT_ORDER);
        $fieldName = $propertyNamesInFile[CategoryDataSetInterface::COLUMN_SORT_ORDER] ?? CategoryDataSetInterface::COLUMN_SORT_ORDER;

        if ($sortOrder === '' && $this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_SORT_ORDER)) {
            return sprintf(CategoryValidationResultBuilderInterface::ERROR_MESSAGE_REQUIRED, $fieldName);
        }

        if ($sortOrder === '' || $this->isWholeNumber($sortOrder)) {
            return null;
        }

        return sprintf('The value \'%s\' in field \'%s\' is not valid because it is not a whole number. Expected: a whole number. Please update the value.', $sortOrder, $fieldName);
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findImageUrlErrors(array $row, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($this->categoryRowReader->extractImageCellsIndexedByLocaleCode($row) as $imageLocaleCode => $imagesIndexedBySortOrder) {
            foreach ($imagesIndexedBySortOrder as $sortOrder => $urlsIndexedBySize) {
                foreach ($urlsIndexedBySize as $size => $url) {
                    if ($this->isUrl($url)) {
                        continue;
                    }

                    $column = sprintf('image_%s.%s.%d', $size, $imageLocaleCode, $sortOrder);

                    $errorMessages[] = sprintf('The value \'%s\' in field \'%s\' is not valid because it is not a URL. Expected: an absolute http or https URL. Please update the value.', $url, $propertyNamesInFile[$column] ?? $column);
                }
            }
        }

        return $errorMessages;
    }

    protected function isWholeNumber(string $value): bool
    {
        return preg_match(static::WHOLE_NUMBER_PATTERN, $value) === 1;
    }

    protected function isFlag(string $value): bool
    {
        return in_array(strtolower($value), [CategoryDataSetInterface::FLAG_TRUE, CategoryDataSetInterface::FLAG_FALSE], true);
    }

    protected function isUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array(parse_url($value, PHP_URL_SCHEME), static::URL_SCHEMES, true);
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function findKeyError(string $categoryKey, array $propertyNamesInFile): ?string
    {
        $fieldName = $propertyNamesInFile[CategoryDataSetInterface::COLUMN_CATEGORY_CODE] ?? CategoryDataSetInterface::COLUMN_CATEGORY_CODE;

        if ($categoryKey === '') {
            return sprintf(CategoryValidationResultBuilderInterface::ERROR_MESSAGE_REQUIRED, $fieldName);
        }

        if (mb_strlen($categoryKey) > static::CATEGORY_KEY_MAX_LENGTH) {
            return sprintf('The value \'%s\' in field \'%s\' is not valid because it is longer than %d characters. Expected: a category code of at most %d characters. Please update the value.', $categoryKey, $fieldName, static::CATEGORY_KEY_MAX_LENGTH, static::CATEGORY_KEY_MAX_LENGTH);
        }

        return null;
    }
}
