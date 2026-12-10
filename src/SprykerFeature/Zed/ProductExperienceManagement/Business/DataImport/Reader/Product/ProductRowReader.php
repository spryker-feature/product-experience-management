<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;

class ProductRowReader implements ProductRowReaderInterface
{
    /**
     * @var non-empty-string
     */
    protected const string LIST_VALUE_SEPARATOR = ';';

    protected const string URL_COLUMN_PATTERN = '/^url\.([a-z]{2}_[a-z]{2})$/';

    protected const string STOCK_COLUMN_PATTERN = '/^stock\.(.+)$/';

    protected const string PATTERN_WAREHOUSE_NAME = '/\((.+)\)/';

    protected const string NOOS_VALUE = 'NOOS';

    protected const string IMAGE_COLUMN_PATTERN = '/^images\.(\w+)\.(.+)\.(\d+)$/';

    protected const string IMAGE_GROUP_KEY_FORMAT = '%s_%d';

    protected const string IMAGE_SIZE_SMALL = 'small';

    protected const string IMAGE_SIZE_LARGE = 'large';

    protected const string DEFAULT_IMAGE_LOCALE_KEY = 'default';

    public function isSimpleProductImport(ImportStepRequestTransfer $importStepRequestTransfer): bool
    {
        return $importStepRequestTransfer->getImportTypeOrFail() === ProductExperienceManagementConfig::IMPORT_TYPE_SIMPLE_PRODUCT_CSV;
    }

    /**
     * {@inheritDoc}
     */
    public function isAbstractRow(array $row, bool $isSimpleProductImport): bool
    {
        return $isSimpleProductImport || !$this->isConcreteRow($row);
    }

    /**
     * {@inheritDoc}
     */
    public function isConcreteRow(array $row): bool
    {
        return $this->getConcreteSku($row) !== '';
    }

    /**
     * {@inheritDoc}
     */
    public function getAbstractSku(array $row): string
    {
        return $this->getCellValue($row, AbstractProductImportStep::COLUMN_ABSTRACT_SKU);
    }

    /**
     * {@inheritDoc}
     */
    public function getConcreteSku(array $row): string
    {
        return $this->getCellValue($row, AbstractProductImportStep::COLUMN_CONCRETE_SKU);
    }

    /**
     * {@inheritDoc}
     */
    public function getCellValue(array $row, string $column): string
    {
        return trim($row[$column] ?? '');
    }

    /**
     * {@inheritDoc}
     */
    public function getFieldName(string $column, array $propertyNamesInFile): string
    {
        return $propertyNamesInFile[$column] ?? $column;
    }

    /**
     * {@inheritDoc}
     */
    public function getListValues(string $value): array
    {
        $values = array_map(trim(...), explode(static::LIST_VALUE_SEPARATOR, $value));

        return array_values(array_filter($values, static fn (string $listValue): bool => $listValue !== ''));
    }

    /**
     * {@inheritDoc}
     */
    public function replaceWithStoredValues(array $rows, array $rowNumbers, string $column, array $storedValuesIndexedByLowerCaseValue): array
    {
        foreach ($rowNumbers as $rowNumber) {
            $cellValue = $this->getCellValue($rows[$rowNumber], $column);
            $storedValue = $storedValuesIndexedByLowerCaseValue[mb_strtolower($cellValue)] ?? null;

            if ($storedValue !== null) {
                $rows[$rowNumber][$column] = $storedValue;

                continue;
            }

            $values = $this->getListValues($cellValue);

            if ($values === []) {
                continue;
            }

            $storedValues = array_map(static fn (string $value): string => $storedValuesIndexedByLowerCaseValue[mb_strtolower($value)] ?? $value, $values);
            $rows[$rowNumber][$column] = implode(static::LIST_VALUE_SEPARATOR, $storedValues);
        }

        return $rows;
    }

    /**
     * {@inheritDoc}
     */
    public function getUrlsIndexedByLocaleCode(array $row): array
    {
        $urlsIndexedByLocaleCode = [];

        foreach ($row as $header => $value) {
            if (!preg_match(static::URL_COLUMN_PATTERN, $header, $matches)) {
                continue;
            }

            $urlsIndexedByLocaleCode[$matches[1]] = trim($value);
        }

        return $urlsIndexedByLocaleCode;
    }

    /**
     * {@inheritDoc}
     */
    public function getStockEntries(array $row, array $propertyNamesInFile): array
    {
        $stockEntries = [];

        foreach ($row as $header => $value) {
            if (!preg_match(static::STOCK_COLUMN_PATTERN, $header)) {
                continue;
            }

            $value = trim($value);
            $fileHeader = $propertyNamesInFile[$header] ?? $header;
            $isNeverOutOfStock = strtoupper($value) === static::NOOS_VALUE;

            $stockEntries[] = [
                ProductRowReaderInterface::STOCK_ENTRY_KEY_WAREHOUSE_NAME => $this->extractWarehouseName($fileHeader),
                ProductRowReaderInterface::STOCK_ENTRY_KEY_FILE_HEADER => $fileHeader,
                ProductRowReaderInterface::STOCK_ENTRY_KEY_QUANTITY => $isNeverOutOfStock ? 0 : (int)$value,
                ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_NEVER_OUT_OF_STOCK => $isNeverOutOfStock,
                ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_VALID => $isNeverOutOfStock || $value === '' || ctype_digit($value),
                ProductRowReaderInterface::STOCK_ENTRY_KEY_RAW_VALUE => $value,
                ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_EMPTY => $value === '',
            ];
        }

        return $stockEntries;
    }

    /**
     * {@inheritDoc}
     */
    public function getImageGroups(array $row): array
    {
        /** @var array<string, array<string, array{urlSmall: string, urlLarge: string, sortOrder: int}>> $imageEntriesIndexedByGroupKey */
        $imageEntriesIndexedByGroupKey = [];

        foreach ($row as $header => $value) {
            if (!preg_match(static::IMAGE_COLUMN_PATTERN, $header, $matches)) {
                continue;
            }

            $localeKey = $matches[2];
            $sortOrder = (int)$matches[3];
            $groupKey = sprintf(static::IMAGE_GROUP_KEY_FORMAT, $localeKey, $sortOrder);
            $imageEntry = $imageEntriesIndexedByGroupKey[$localeKey][$groupKey] ?? [ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_SMALL => '', ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_LARGE => '', ProductRowReaderInterface::IMAGE_ENTRY_KEY_SORT_ORDER => $sortOrder];

            if ($matches[1] === static::IMAGE_SIZE_SMALL) {
                $imageEntry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_SMALL] = trim($value);
            }

            if ($matches[1] === static::IMAGE_SIZE_LARGE) {
                $imageEntry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_LARGE] = trim($value);
            }

            $imageEntriesIndexedByGroupKey[$localeKey][$groupKey] = $imageEntry;
        }

        return array_map(array_values(...), $imageEntriesIndexedByGroupKey);
    }

    public function isDefaultImageLocale(string $localeKey): bool
    {
        return $localeKey === static::DEFAULT_IMAGE_LOCALE_KEY;
    }

    protected function extractWarehouseName(string $fileHeader): string
    {
        if (preg_match(static::PATTERN_WAREHOUSE_NAME, $fileHeader, $matches)) {
            return $matches[1];
        }

        return $fileHeader;
    }
}
