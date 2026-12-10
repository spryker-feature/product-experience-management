<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSetQuery;
use Spryker\Zed\ProductImage\Dependency\ProductImageEvents;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group Product
 * @group ProductConcreteImageStepTest
 * Add your own group annotations below this line
 */
class ProductConcreteImageStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_IMAGE_LARGE_DEFAULT_1 = 'images.large.default.1';

    protected const string COLUMN_IMAGE_LARGE_DEFAULT_2 = 'images.large.default.2';

    protected const string IMAGE_URL = 'https://images.example.com/product-1-1-large.jpg';

    protected const int CSV_ROW_NUMBER = 2;

    protected ProductExperienceManagementBusinessTester $tester;

    public function testWritesTheImagesOfAConcreteRowToTheImageSetOfTheConcreteProductAndPublishesItsAbstractProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $idProduct = $productConcreteTransfer->getIdProductConcreteOrFail();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => static::IMAGE_URL,
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $imageSetEntity = SpyProductImageSetQuery::create()->filterByFkProduct($idProduct)->findOne();
        $this->assertNotNull($imageSetEntity);
        $this->assertSame(static::IMAGE_URL, $imageSetEntity->getSpyProductImageSetToProductImages()->getFirst()->getSpyProductImage()->getExternalUrlLarge());
        $this->assertNull(SpyProductImageSetQuery::create()->filterByFkProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail())->findOne(), 'the abstract product is the abstract step\'s job');
        $eventNames = array_map(static fn ($publishEvent): string => $publishEvent->getEventNameOrFail(), $response->getPublishEvents()->getArrayCopy());
        $this->assertContains(ProductImageEvents::PRODUCT_IMAGE_PRODUCT_CONCRETE_PUBLISH, $eventNames);
        $this->assertContains(ProductImageEvents::PRODUCT_IMAGE_PRODUCT_ABSTRACT_PUBLISH, $eventNames, 'the storefront reads the images of a concrete through its abstract');
    }

    public function testSkipsAnAbstractRow(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => static::IMAGE_URL,
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertNull(SpyProductImageSetQuery::create()->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())->findOne());
    }

    public function testEmptyCellsDeleteTheImageOfTheirPositionAndKeepTheOthers(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = [
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => static::IMAGE_URL,
            static::COLUMN_IMAGE_LARGE_DEFAULT_2 => static::IMAGE_URL,
        ];
        $this->executeStep($row);
        $newProductConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => '',
        ], [
            static::COLUMN_ABSTRACT_SKU => $newProductConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $newProductConcreteTransfer->getSkuOrFail(),
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => '',
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $imageSetEntity = SpyProductImageSetQuery::create()->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())->findOne();
        $this->assertNotNull($imageSetEntity);
        $sortOrders = array_map(static fn ($relationEntity): int => (int)$relationEntity->getSortOrder(), $imageSetEntity->getSpyProductImageSetToProductImages()->getArrayCopy());
        $this->assertSame([2], $sortOrders, 'the empty position is deleted, the position missing from the file is kept');
        $this->assertNull(SpyProductImageSetQuery::create()->filterByFkProduct($newProductConcreteTransfer->getIdProductConcreteOrFail())->findOne(), 'a product without images gets no image set from empty cells');
    }

    /**
     * @param array<string, string> ...$rows
     */
    protected function executeStep(array ...$rows): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $step = $factory->createProductConcreteImageStep();
        $step->resetCache();

        return $step->executeBatch($this->tester->createImportStepRequest(array_combine(range(static::CSV_ROW_NUMBER, static::CSV_ROW_NUMBER + count($rows) - 1), $rows)));
    }
}
