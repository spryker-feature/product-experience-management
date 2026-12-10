<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductShipmentTypeQuery;
use Orm\Zed\ShipmentType\Persistence\Map\SpyShipmentTypeTableMap;
use Orm\Zed\ShipmentType\Persistence\SpyShipmentTypeQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductShipmentTypeValidator implements ProductRowValidatorInterface
{
    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        if (!class_exists(SpyProductShipmentTypeQuery::class)) {
            return [];
        }

        $fieldName = $this->productRowReader->getFieldName(AbstractProductImportStep::COLUMN_SHIPMENT_TYPES, $importStepRequestTransfer->getPropertyNamesInFile());
        $shipmentTypeKeys = $this->getShipmentTypeKeys();
        $errorMessagesIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            if (!$this->productRowReader->isConcreteRow($row) || !array_key_exists(AbstractProductImportStep::COLUMN_SHIPMENT_TYPES, $row)) {
                continue;
            }

            $unknownShipmentTypeKeys = array_diff($this->productRowReader->getListValues($row[AbstractProductImportStep::COLUMN_SHIPMENT_TYPES]), $shipmentTypeKeys);

            foreach ($unknownShipmentTypeKeys as $shipmentTypeKey) {
                $errorMessagesIndexedByRowNumber[$rowNumber][] = sprintf(ProductCoreValidator::ERROR_MESSAGE_VALUE_NOT_SUPPORTED, $fieldName, $shipmentTypeKey, implode(', ', $shipmentTypeKeys));
            }
        }

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @return array<string>
     */
    protected function getShipmentTypeKeys(): array
    {
        /** @var array<string|null> $shipmentTypeKeys */
        $shipmentTypeKeys = SpyShipmentTypeQuery::create()
            ->select([SpyShipmentTypeTableMap::COL_KEY])
            ->find()
            ->getData();

        return array_values(array_filter($shipmentTypeKeys, static fn (?string $shipmentTypeKey): bool => $shipmentTypeKey !== null));
    }
}
