<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Store\Persistence\Map\SpyStoreTableMap;
use Orm\Zed\Store\Persistence\SpyStoreQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductStoreValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_STORES_NOT_VALID = 'The \'%s\' value \'%s\' is not valid. Store names should be separated by semicolon “;”, for example “DE;AT”';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $fieldName = $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_STORES, $importStepRequestTransfer->getPropertyNamesInFile());
        $storesIndexedByRowNumber = $this->getStoresIndexedByRowNumber($importStepRequestTransfer);
        $storeNamesIndexedByLowerCaseName = $this->getExistingStoreNamesIndexedByLowerCaseName($storesIndexedByRowNumber);
        $missingStoresErrorMessage = in_array('', $storesIndexedByRowNumber, true)
            ? sprintf(ProductCoreValidator::ERROR_MESSAGE_ENUM_VALUE_MISSING, $fieldName, implode(', ', $this->getStoreNames()))
            : null;
        $errorMessagesIndexedByRowNumber = [];

        foreach ($storesIndexedByRowNumber as $rowNumber => $stores) {
            $errorMessage = $stores === '' ? $missingStoresErrorMessage : $this->findStoresError($stores, $fieldName, $storeNamesIndexedByLowerCaseName);

            if ($errorMessage !== null) {
                $errorMessagesIndexedByRowNumber[$rowNumber] = [$errorMessage];
            }
        }

        $importStepRequestTransfer->setRows($this->productRowReader->replaceWithStoredValues(
            $importStepRequestTransfer->getRows(),
            array_keys($storesIndexedByRowNumber),
            AbstractProductImportStep::COLUMN_STORES,
            $storeNamesIndexedByLowerCaseName,
        ));

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<string, string> $storeNamesIndexedByLowerCaseName
     */
    protected function findStoresError(string $stores, string $fieldName, array $storeNamesIndexedByLowerCaseName): ?string
    {
        foreach ($this->productRowReader->getListValues($stores) as $storeName) {
            if (!isset($storeNamesIndexedByLowerCaseName[mb_strtolower($storeName)])) {
                return sprintf(static::ERROR_MESSAGE_STORES_NOT_VALID, $fieldName, $stores);
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function getStoresIndexedByRowNumber(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $isSimpleProductImport = $this->productRowReader->isSimpleProductImport($importStepRequestTransfer);
        $storesIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            if ($this->productRowReader->isAbstractRow($row, $isSimpleProductImport)) {
                $storesIndexedByRowNumber[$rowNumber] = $this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_STORES);
            }
        }

        return $storesIndexedByRowNumber;
    }

    /**
     * @param array<int, string> $storesIndexedByRowNumber
     *
     * @return array<string, string>
     */
    protected function getExistingStoreNamesIndexedByLowerCaseName(array $storesIndexedByRowNumber): array
    {
        $storeNames = array_unique(array_merge([], ...array_map($this->productRowReader->getListValues(...), array_values($storesIndexedByRowNumber))));

        if ($storeNames === []) {
            return [];
        }

        /** @var array<string> $existingStoreNames */
        $existingStoreNames = SpyStoreQuery::create()
            ->filterByName_In(array_values($storeNames))
            ->select([SpyStoreTableMap::COL_NAME])
            ->find()
            ->getData();

        return array_combine(array_map(mb_strtolower(...), $existingStoreNames), $existingStoreNames);
    }

    /**
     * @return array<string>
     */
    protected function getStoreNames(): array
    {
        /** @var array<string> $storeNames */
        $storeNames = SpyStoreQuery::create()
            ->orderByIdStore()
            ->select([SpyStoreTableMap::COL_NAME])
            ->find()
            ->getData();

        return $storeNames;
    }
}
