<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductQuery;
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
 * @group ProductConcretePriceStepTest
 * Add your own group annotations below this line
 */
class ProductConcretePriceStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_PRICE_DEFAULT_GROSS = 'price.default.de.eur.gross';

    protected const int CSV_ROW_NUMBER = 2;

    protected ProductExperienceManagementBusinessTester $tester;

    public function testCreatesThePriceProductOfTheConcreteProductOfAConcreteRow(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $idProduct = $productConcreteTransfer->getIdProductConcreteOrFail();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_PRICE_DEFAULT_GROSS => '2490',
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertNotNull(SpyPriceProductQuery::create()->filterByFkProduct($idProduct)->findOne());
        $this->assertNull(SpyPriceProductQuery::create()->filterByFkProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail())->findOne(), 'the abstract product is the abstract step\'s job');
    }

    public function testSkipsAnAbstractRow(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_PRICE_DEFAULT_GROSS => '2490',
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertNull(SpyPriceProductQuery::create()->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())->findOne());
    }

    /**
     * @param array<string, string> $row
     */
    protected function executeStep(array $row): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $step = $factory->createProductConcretePriceStep();
        $step->resetCache();

        return $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row]));
    }
}
