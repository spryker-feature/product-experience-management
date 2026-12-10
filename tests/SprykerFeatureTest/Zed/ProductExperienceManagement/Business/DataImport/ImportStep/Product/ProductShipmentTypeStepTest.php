<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ShipmentTypeTransfer;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductShipmentTypeQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group Product
 * @group ProductShipmentTypeStepTest
 */
class ProductShipmentTypeStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_SHIPMENT_TYPES = 'shipment_types';

    protected const int CSV_ROW_NUMBER = 3;

    protected ProductExperienceManagementBusinessTester $tester;

    protected function _after(): void
    {
        $this->createStep()->resetCache();

        parent::_after();
    }

    /**
     * The step loads every shipment type once and remembers that in a warmed-up flag. Resetting the cache array
     * without that flag left the step with an empty cache it believed to be complete, so every shipment type was
     * reported as missing from the second batch on.
     */
    public function testStillResolvesShipmentTypesAfterTheCacheWasReset(): void
    {
        // Arrange
        $shipmentTypeTransfer = $this->tester->haveShipmentType([ShipmentTypeTransfer::IS_ACTIVE => true]);
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = [
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_SHIPMENT_TYPES => $shipmentTypeTransfer->getKeyOrFail(),
        ];
        $step = $this->createStep();
        $warmedUpResponse = $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row]));

        // Act
        $step->resetCache();
        $response = $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER + 1 => $row]));

        // Assert
        $this->assertTrue($warmedUpResponse->getIsSuccessful());
        $this->assertTrue($response->getIsSuccessful(), 'After a cache reset the step must load the shipment types again');
        $this->assertCount(0, $response->getErrors());
    }

    public function testTheListOfTheFileReplacesTheShipmentTypesAndAnEmptyCellRemovesThem(): void
    {
        // Arrange
        $firstShipmentTypeTransfer = $this->tester->haveShipmentType([ShipmentTypeTransfer::IS_ACTIVE => true]);
        $secondShipmentTypeTransfer = $this->tester->haveShipmentType([ShipmentTypeTransfer::IS_ACTIVE => true]);
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = [
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_SHIPMENT_TYPES => $firstShipmentTypeTransfer->getKeyOrFail(),
        ];
        $step = $this->createStep();
        $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row]));

        // Act
        $replaceResponse = $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => [static::COLUMN_SHIPMENT_TYPES => $secondShipmentTypeTransfer->getKeyOrFail()] + $row]));
        $shipmentTypeIdsAfterReplace = $this->findShipmentTypeIds($productConcreteTransfer->getIdProductConcreteOrFail());
        $clearResponse = $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => [static::COLUMN_SHIPMENT_TYPES => ''] + $row]));

        // Assert
        $this->assertTrue($replaceResponse->getIsSuccessful());
        $this->assertTrue($clearResponse->getIsSuccessful());
        $this->assertSame([$secondShipmentTypeTransfer->getIdShipmentTypeOrFail()], $shipmentTypeIdsAfterReplace, 'the file replaces the shipment types, as the Back Office does');
        $this->assertSame([], $this->findShipmentTypeIds($productConcreteTransfer->getIdProductConcreteOrFail()), 'an empty cell removes every shipment type');
    }

    public function testTheLastRowOfAConcreteSkuRepeatedInTheBatchWins(): void
    {
        // Arrange
        $firstShipmentTypeTransfer = $this->tester->haveShipmentType([ShipmentTypeTransfer::IS_ACTIVE => true]);
        $secondShipmentTypeTransfer = $this->tester->haveShipmentType([ShipmentTypeTransfer::IS_ACTIVE => true]);
        $unlinkedProductConcreteTransfer = $this->tester->haveProduct();
        $linkedProductConcreteTransfer = $this->tester->haveProduct();
        $unlinkedProductRow = [
            static::COLUMN_ABSTRACT_SKU => $unlinkedProductConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $unlinkedProductConcreteTransfer->getSkuOrFail(),
        ];
        $linkedProductRow = [
            static::COLUMN_ABSTRACT_SKU => $linkedProductConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $linkedProductConcreteTransfer->getSkuOrFail(),
            static::COLUMN_SHIPMENT_TYPES => $firstShipmentTypeTransfer->getKeyOrFail(),
        ];
        $step = $this->createStep();
        $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $linkedProductRow]));

        // Act
        $response = $step->executeBatch($this->tester->createImportStepRequest([
            static::CSV_ROW_NUMBER => [static::COLUMN_SHIPMENT_TYPES => $firstShipmentTypeTransfer->getKeyOrFail()] + $unlinkedProductRow,
            static::CSV_ROW_NUMBER + 1 => [static::COLUMN_SHIPMENT_TYPES => $secondShipmentTypeTransfer->getKeyOrFail()] + $unlinkedProductRow,
            static::CSV_ROW_NUMBER + 2 => [static::COLUMN_SHIPMENT_TYPES => ''] + $linkedProductRow,
            static::CSV_ROW_NUMBER + 3 => $linkedProductRow,
        ]));

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame([$secondShipmentTypeTransfer->getIdShipmentTypeOrFail()], $this->findShipmentTypeIds($unlinkedProductConcreteTransfer->getIdProductConcreteOrFail()), 'the shipment types of the earlier row are not added');
        $this->assertSame([$firstShipmentTypeTransfer->getIdShipmentTypeOrFail()], $this->findShipmentTypeIds($linkedProductConcreteTransfer->getIdProductConcreteOrFail()), 'a stored shipment type the last row keeps is not inserted again');
    }

    /**
     * @return array<int>
     */
    protected function findShipmentTypeIds(int $idProduct): array
    {
        $shipmentTypeIds = [];

        foreach (SpyProductShipmentTypeQuery::create()->filterByFkProduct($idProduct)->find() as $productShipmentTypeEntity) {
            $shipmentTypeIds[] = $productShipmentTypeEntity->getFkShipmentType();
        }

        return $shipmentTypeIds;
    }

    protected function createStep(): AbstractProductImportStep
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep $step */
        $step = $factory->createProductShipmentTypeStep();

        return $step;
    }
}
