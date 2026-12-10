<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

interface CategoryRowReaderInterface
{
    /**
     * @param array<string, string> $row
     */
    public function getCellValue(array $row, string $column): string;

    /**
     * @param array<string, string> $row
     */
    public function hasColumn(array $row, string $column): bool;

    public function isFlagOn(string $value): bool;

    public function lowerCaseCategoryKey(string $categoryKey): string;

    /**
     * @return array<string>
     */
    public function getCellValues(string $cell): array;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<string, string>>
     */
    public function extractLocalizedCellsIndexedByLocaleCode(array $row): array;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<int, array<string, string>>>
     */
    public function extractImageCellsIndexedByLocaleCode(array $row): array;

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string>
     */
    public function collectCategoryKeys(array $rows): array;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    public function getNamesIndexedByLocaleCode(array $row): array;

    /**
     * @param array<string, string> $row
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     *
     * @return array<int, string>
     */
    public function getNamesIndexedByIdLocale(array $row, array $localeIdsIndexedByLocaleCode): array;

    /**
     * @param array<string, string> $row
     * @param array<string, int> $templateIdsIndexedByName
     */
    public function findIdCategoryTemplate(array $row, array $templateIdsIndexedByName): ?int;

    /**
     * @param array<string, string> $row
     */
    public function isFlagCellOn(array $row, string $column): bool;
}
