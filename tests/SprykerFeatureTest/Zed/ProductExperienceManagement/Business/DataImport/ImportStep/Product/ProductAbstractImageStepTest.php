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
 * @group ProductAbstractImageStepTest
 * Add your own group annotations below this line
 */
class ProductAbstractImageStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_IMAGE_LARGE_DEFAULT_1 = 'images.large.default.1';

    protected const string IMAGE_URL = 'https://images.example.com/product-1-large.jpg';

    protected const int CSV_ROW_NUMBER = 2;

    protected ProductExperienceManagementBusinessTester $tester;

    public function testWritesTheImagesOfAnAbstractRowToTheImageSetOfTheAbstractProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => static::IMAGE_URL,
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $imageSetEntity = SpyProductImageSetQuery::create()->filterByFkProductAbstract($idProductAbstract)->findOne();
        $this->assertNotNull($imageSetEntity);
        $this->assertSame(static::IMAGE_URL, $imageSetEntity->getSpyProductImageSetToProductImages()->getFirst()->getSpyProductImage()->getExternalUrlLarge());
        $this->assertNull(SpyProductImageSetQuery::create()->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())->findOne(), 'the concrete product is the concrete step\'s job');
        $eventNames = array_map(static fn ($publishEvent): string => $publishEvent->getEventNameOrFail(), $response->getPublishEvents()->getArrayCopy());
        $this->assertContains(ProductImageEvents::PRODUCT_IMAGE_PRODUCT_ABSTRACT_PUBLISH, $eventNames);
    }

    public function testRejectsAnAbstractRowWithAnInvalidImageUrl(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => 'not-a-url',
        ]);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame("The image URL 'not-a-url' is not a valid URL.", $response->getErrors()->offsetGet(0)->getErrorMessageOrFail());
        $this->assertNull(SpyProductImageSetQuery::create()->filterByFkProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail())->findOne());
    }

    public function testSkipsAConcreteRow(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_IMAGE_LARGE_DEFAULT_1 => static::IMAGE_URL,
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertNull(SpyProductImageSetQuery::create()->filterByFkProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail())->findOne());
    }

    /**
     * @param array<string, string> $row
     */
    protected function executeStep(array $row): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $step = $factory->createProductAbstractImageStep();
        $step->resetCache();

        return $this->tester->executeImportStepAfterValidation($step, $this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row]), [$factory->createProductImageValidator()]);
    }
}
