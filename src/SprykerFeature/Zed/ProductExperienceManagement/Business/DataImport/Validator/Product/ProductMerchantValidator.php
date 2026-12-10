<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Merchant\Persistence\Map\SpyMerchantTableMap;
use Orm\Zed\Merchant\Persistence\SpyMerchantQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductMerchantValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_MERCHANT_NOT_FOUND = 'The \'%s\' \'%s\' does not exist in the system. Provide a valid merchant reference, merchant names are not supported.';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $isSimpleProductImport = $this->productRowReader->isSimpleProductImport($importStepRequestTransfer);
        $fieldName = $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_MERCHANT, $importStepRequestTransfer->getPropertyNamesInFile());
        $merchantReferencesIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            if ($this->productRowReader->isAbstractRow($row, $isSimpleProductImport)) {
                $merchantReferencesIndexedByRowNumber[$rowNumber] = $this->productRowReader->getCellValue($row, AbstractProductImportStep::COLUMN_MERCHANT);
            }
        }

        $merchantReferencesIndexedByRowNumber = array_filter($merchantReferencesIndexedByRowNumber);
        $merchantReferencesIndexedByLowerCaseReference = $this->getExistingMerchantReferencesIndexedByLowerCaseReference($merchantReferencesIndexedByRowNumber);
        $errorMessagesIndexedByRowNumber = [];

        foreach ($merchantReferencesIndexedByRowNumber as $rowNumber => $merchantReference) {
            if (!isset($merchantReferencesIndexedByLowerCaseReference[mb_strtolower($merchantReference)])) {
                $errorMessagesIndexedByRowNumber[$rowNumber] = [sprintf(static::ERROR_MESSAGE_MERCHANT_NOT_FOUND, $fieldName, $merchantReference)];
            }
        }

        $importStepRequestTransfer->setRows($this->productRowReader->replaceWithStoredValues(
            $importStepRequestTransfer->getRows(),
            array_keys($merchantReferencesIndexedByRowNumber),
            AbstractProductImportStep::COLUMN_MERCHANT,
            $merchantReferencesIndexedByLowerCaseReference,
        ));

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<int, string> $merchantReferencesIndexedByRowNumber
     *
     * @return array<string, string>
     */
    protected function getExistingMerchantReferencesIndexedByLowerCaseReference(array $merchantReferencesIndexedByRowNumber): array
    {
        if ($merchantReferencesIndexedByRowNumber === []) {
            return [];
        }

        /** @var array<string> $existingMerchantReferences */
        $existingMerchantReferences = SpyMerchantQuery::create()
            ->filterByMerchantReference_In(array_values(array_unique($merchantReferencesIndexedByRowNumber)))
            ->select([SpyMerchantTableMap::COL_MERCHANT_REFERENCE])
            ->find()
            ->getData();

        return array_combine(array_map(mb_strtolower(...), $existingMerchantReferences), $existingMerchantReferences);
    }
}
