<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Stock\Persistence\Map\SpyStockTableMap;
use Orm\Zed\Stock\Persistence\SpyStockQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductStockValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_STOCK_NOT_VALID = 'The \'%s\' value \'%s\' is not valid. Valid values are 0, an integer above 0 or NOOS (Never out of stock)';

    protected const string ERROR_MESSAGE_WAREHOUSE_NOT_FOUND = 'The value \'%s\' in field \'%s\' is not valid because the warehouse does not exist.';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $stockEntriesIndexedByRowNumber = $this->getStockEntriesIndexedByRowNumber($importStepRequestTransfer);
        $warehouseNamesIndexedByLowerCaseName = $this->getExistingWarehouseNamesIndexedByLowerCaseName($stockEntriesIndexedByRowNumber);
        $errorMessagesIndexedByRowNumber = [];

        foreach ($stockEntriesIndexedByRowNumber as $rowNumber => $stockEntries) {
            foreach ($stockEntries as $stockEntry) {
                $errorMessage = $this->findStockEntryError($stockEntry[ProductRowReaderInterface::STOCK_ENTRY_KEY_IS_VALID], $stockEntry[ProductRowReaderInterface::STOCK_ENTRY_KEY_WAREHOUSE_NAME], $stockEntry[ProductRowReaderInterface::STOCK_ENTRY_KEY_FILE_HEADER], $stockEntry[ProductRowReaderInterface::STOCK_ENTRY_KEY_RAW_VALUE], $warehouseNamesIndexedByLowerCaseName);

                if ($errorMessage !== null) {
                    $errorMessagesIndexedByRowNumber[$rowNumber][] = $errorMessage;
                }
            }
        }

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<string, string> $warehouseNamesIndexedByLowerCaseName
     */
    protected function findStockEntryError(
        bool $isValid,
        string $warehouseName,
        string $fileHeader,
        string $rawValue,
        array $warehouseNamesIndexedByLowerCaseName
    ): ?string {
        if (!$isValid) {
            return sprintf(static::ERROR_MESSAGE_STOCK_NOT_VALID, $fileHeader, $rawValue);
        }

        if (isset($warehouseNamesIndexedByLowerCaseName[mb_strtolower($warehouseName)])) {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_WAREHOUSE_NOT_FOUND, $warehouseName, $fileHeader);
    }

    /**
     * @return array<int, array<array{warehouseName: string, fileHeader: string, quantity: int, isNeverOutOfStock: bool, isValid: bool, rawValue: string, isEmpty: bool}>>
     */
    protected function getStockEntriesIndexedByRowNumber(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $stockEntriesIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            if ($this->productRowReader->isConcreteRow($row)) {
                $stockEntriesIndexedByRowNumber[$rowNumber] = $this->productRowReader->getStockEntries($row, $importStepRequestTransfer->getPropertyNamesInFile());
            }
        }

        return array_filter($stockEntriesIndexedByRowNumber);
    }

    /**
     * @param array<int, array<array{warehouseName: string, fileHeader: string, quantity: int, isNeverOutOfStock: bool, isValid: bool, rawValue: string, isEmpty: bool}>> $stockEntriesIndexedByRowNumber
     *
     * @return array<string, string>
     */
    protected function getExistingWarehouseNamesIndexedByLowerCaseName(array $stockEntriesIndexedByRowNumber): array
    {
        $warehouseNames = array_unique(array_column(array_merge([], ...array_values($stockEntriesIndexedByRowNumber)), 'warehouseName'));

        if ($warehouseNames === []) {
            return [];
        }

        /** @var array<string> $existingWarehouseNames */
        $existingWarehouseNames = SpyStockQuery::create()
            ->filterByName_In(array_values($warehouseNames))
            ->select([SpyStockTableMap::COL_NAME])
            ->find()
            ->getData();

        return array_combine(array_map(mb_strtolower(...), $existingWarehouseNames), $existingWarehouseNames);
    }
}
