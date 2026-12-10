<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;

class CategoryRowReader implements CategoryRowReaderInterface
{
    protected const string LOCALIZED_COLUMN_PATTERN = '/^(name|meta_title|meta_description|meta_keywords)\.(.+)$/';

    protected const int LOCALIZED_COLUMN_MATCH_ATTRIBUTE = 1;

    protected const int LOCALIZED_COLUMN_MATCH_LOCALE = 2;

    protected const string IMAGE_COLUMN_PATTERN = '/^image_(small|large)\.(.+)\.(\d+)$/';

    protected const int IMAGE_COLUMN_MATCH_SIZE = 1;

    protected const int IMAGE_COLUMN_MATCH_LOCALE = 2;

    protected const int IMAGE_COLUMN_MATCH_NUMBER = 3;

    /**
     * @phpstan-var non-empty-string
     */
    protected const string LIST_SEPARATOR = ';';

    /**
     * @param array<string, string> $row
     */
    public function getCellValue(array $row, string $column): string
    {
        return trim($row[$column] ?? '');
    }

    /**
     * @param array<string, string> $row
     */
    public function hasColumn(array $row, string $column): bool
    {
        return array_key_exists($column, $row);
    }

    public function isFlagOn(string $value): bool
    {
        return strtolower(trim($value)) === CategoryDataSetInterface::FLAG_TRUE;
    }

    public function lowerCaseCategoryKey(string $categoryKey): string
    {
        return mb_strtolower($categoryKey);
    }

    /**
     * @return array<string>
     */
    public function getCellValues(string $cell): array
    {
        $values = [];

        foreach (explode(static::LIST_SEPARATOR, $cell) as $value) {
            $value = trim($value);

            if ($value !== '') {
                $values[$value] = $value;
            }
        }

        return array_values($values);
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<string, string>>
     */
    public function extractLocalizedCellsIndexedByLocaleCode(array $row): array
    {
        $localizedCells = [];

        foreach ($row as $column => $value) {
            if (preg_match(static::LOCALIZED_COLUMN_PATTERN, $column, $matches)) {
                $localizedCells[$matches[static::LOCALIZED_COLUMN_MATCH_LOCALE]][$matches[static::LOCALIZED_COLUMN_MATCH_ATTRIBUTE]] = $value;
            }
        }

        return $localizedCells;
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<int, array<string, string>>>
     */
    public function extractImageCellsIndexedByLocaleCode(array $row): array
    {
        $imageCells = [];

        foreach ($row as $column => $value) {
            if (!preg_match(static::IMAGE_COLUMN_PATTERN, $column, $matches)) {
                continue;
            }

            $imageCells[$matches[static::IMAGE_COLUMN_MATCH_LOCALE]] ??= [];

            if (trim($value) !== '') {
                $imageCells[$matches[static::IMAGE_COLUMN_MATCH_LOCALE]][(int)$matches[static::IMAGE_COLUMN_MATCH_NUMBER]][$matches[static::IMAGE_COLUMN_MATCH_SIZE]] = trim($value);
            }
        }

        return $imageCells;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    public function collectCategoryKeys(array $rows): array
    {
        $categoryKeys = [];

        foreach ($rows as $row) {
            $additionalParentKeys = $this->getCellValues($this->getCellValue($row, CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES));

            foreach ([$this->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE), $this->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE), ...$additionalParentKeys] as $categoryKey) {
                if ($categoryKey !== '') {
                    $categoryKeys[$this->lowerCaseCategoryKey($categoryKey)] = $categoryKey;
                }
            }
        }

        return array_values($categoryKeys);
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    public function getNamesIndexedByLocaleCode(array $row): array
    {
        $names = [];

        foreach ($this->extractLocalizedCellsIndexedByLocaleCode($row) as $localeCode => $cells) {
            $names[$localeCode] = trim($cells[CategoryDataSetInterface::COLUMN_PREFIX_NAME] ?? '');
        }

        return $names;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     *
     * @return array<int, string>
     */
    public function getNamesIndexedByIdLocale(array $row, array $localeIdsIndexedByLocaleCode): array
    {
        $namesIndexedByIdLocale = [];

        foreach ($this->extractLocalizedCellsIndexedByLocaleCode($row) as $localeCode => $cells) {
            $name = trim($cells[CategoryDataSetInterface::COLUMN_PREFIX_NAME] ?? '');

            if ($name !== '' && isset($localeIdsIndexedByLocaleCode[$localeCode])) {
                $namesIndexedByIdLocale[$localeIdsIndexedByLocaleCode[$localeCode]] = $name;
            }
        }

        return $namesIndexedByIdLocale;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $templateIdsIndexedByName
     */
    public function findIdCategoryTemplate(array $row, array $templateIdsIndexedByName): ?int
    {
        $templateName = $this->getCellValue($row, CategoryDataSetInterface::COLUMN_TEMPLATE);

        if ($templateName === '') {
            return null;
        }

        return $templateIdsIndexedByName[$templateName];
    }

    /**
     * @param array<string, string> $row
     */
    public function isFlagCellOn(array $row, string $column): bool
    {
        return $this->isFlagOn($this->getCellValue($row, $column));
    }
}
