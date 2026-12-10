<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;

interface ProductRowReaderInterface
{
    public const string STOCK_ENTRY_KEY_WAREHOUSE_NAME = 'warehouseName';

    public const string STOCK_ENTRY_KEY_FILE_HEADER = 'fileHeader';

    public const string STOCK_ENTRY_KEY_QUANTITY = 'quantity';

    public const string STOCK_ENTRY_KEY_IS_NEVER_OUT_OF_STOCK = 'isNeverOutOfStock';

    public const string STOCK_ENTRY_KEY_IS_VALID = 'isValid';

    public const string STOCK_ENTRY_KEY_RAW_VALUE = 'rawValue';

    public const string STOCK_ENTRY_KEY_IS_EMPTY = 'isEmpty';

    public const string IMAGE_ENTRY_KEY_URL_SMALL = 'urlSmall';

    public const string IMAGE_ENTRY_KEY_URL_LARGE = 'urlLarge';

    public const string IMAGE_ENTRY_KEY_SORT_ORDER = 'sortOrder';

    public const string ROW_URL_KEY_ID_LOCALE = 'idLocale';

    public const string ROW_URL_KEY_URL = 'url';

    public function isSimpleProductImport(ImportStepRequestTransfer $importStepRequestTransfer): bool;

    /**
     * @param array<string, string> $row
     */
    public function isAbstractRow(array $row, bool $isSimpleProductImport): bool;

    /**
     * @param array<string, string> $row
     */
    public function isConcreteRow(array $row): bool;

    /**
     * @param array<string, string> $row
     */
    public function getAbstractSku(array $row): string;

    /**
     * @param array<string, string> $row
     */
    public function getConcreteSku(array $row): string;

    /**
     * @param array<string, string> $row
     */
    public function getCellValue(array $row, string $column): string;

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    public function getFieldName(string $column, array $propertyNamesInFile): string;

    /**
     * @return array<string>
     */
    public function getListValues(string $value): array;

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<int> $rowNumbers
     * @param array<string, string> $storedValuesIndexedByLowerCaseValue
     *
     * @return array<int, array<string, string>>
     */
    public function replaceWithStoredValues(array $rows, array $rowNumbers, string $column, array $storedValuesIndexedByLowerCaseValue): array;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string> Trimmed URL of every `url.{locale}` column, empty ones included, indexed by locale code
     */
    public function getUrlsIndexedByLocaleCode(array $row): array;

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<array{warehouseName: string, fileHeader: string, quantity: int, isNeverOutOfStock: bool, isValid: bool, rawValue: string, isEmpty: bool}>
     */
    public function getStockEntries(array $row, array $propertyNamesInFile): array;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<array{urlSmall: string, urlLarge: string, sortOrder: int}>>
     */
    public function getImageGroups(array $row): array;

    public function isDefaultImageLocale(string $localeKey): bool;
}
