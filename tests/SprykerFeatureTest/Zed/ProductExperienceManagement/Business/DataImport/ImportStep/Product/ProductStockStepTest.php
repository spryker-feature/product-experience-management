<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Stock\Persistence\SpyStockProduct;
use Orm\Zed\Stock\Persistence\SpyStockProductQuery;
use Orm\Zed\Stock\Persistence\SpyStockQuery;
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
 * @group ProductStockStepTest
 * Add your own group annotations below this line
 */
class ProductStockStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_STOCK_WAREHOUSE1 = 'stock.warehouse1';

    protected const string PROPERTY_NAME_STOCK_WAREHOUSE1_IN_FILE = 'Stock (Warehouse1)';

    protected const int CSV_ROW_NUMBER = 2;

    protected const string WAREHOUSE_NAME = 'Warehouse1';

    protected ProductExperienceManagementBusinessTester $tester;

    /**
     * @dataProvider invalidQuantityDataProvider
     */
    public function testRejectsAQuantityThatIsNotZeroAPositiveIntegerOrNoos(string $quantity): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep($productConcreteTransfer->getAbstractSkuOrFail(), $productConcreteTransfer->getSkuOrFail(), $quantity);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            sprintf('The \'Stock (Warehouse1)\' value \'%s\' is not valid. Valid values are 0, an integer above 0 or NOOS (Never out of stock)', $quantity),
            $response->getErrors()->offsetGet(0)->getErrorMessageOrFail(),
        );
    }

    public function testAnEmptyCellResetsTheStockOfTheWarehouseAndCreatesNone(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $otherProductConcreteTransfer = $this->tester->haveProduct();
        $stockEntity = SpyStockQuery::create()->filterByName(static::WAREHOUSE_NAME)->findOneOrCreate();
        $stockEntity->save();
        (new SpyStockProduct())
            ->setFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())
            ->setFkStock($stockEntity->getIdStock())
            ->setQuantity('5')
            ->setIsNeverOutOfStock(true)
            ->save();

        // Act
        $response = $this->executeStep($productConcreteTransfer->getAbstractSkuOrFail(), $productConcreteTransfer->getSkuOrFail(), '');
        $otherResponse = $this->executeStep($otherProductConcreteTransfer->getAbstractSkuOrFail(), $otherProductConcreteTransfer->getSkuOrFail(), '');

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertTrue($otherResponse->getIsSuccessful());
        $stockProductEntity = SpyStockProductQuery::create()->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())->filterByFkStock($stockEntity->getIdStock())->findOne();
        $this->assertNotNull($stockProductEntity);
        $this->assertSame(0, (int)$stockProductEntity->getQuantity(), 'an empty cell clears the quantity');
        $this->assertFalse($stockProductEntity->getIsNeverOutOfStock(), 'an empty cell turns never-out-of-stock off');
        $this->assertSame(0, SpyStockProductQuery::create()->filterByFkProduct($otherProductConcreteTransfer->getIdProductConcreteOrFail())->filterByFkStock($stockEntity->getIdStock())->count(), 'an empty cell creates no stock');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidQuantityDataProvider(): array
    {
        return [
            'negative' => ['-5'],
            'decimal' => ['1.5'],
            'text' => ['many'],
        ];
    }

    protected function executeStep(string $abstractSku, string $concreteSku, string $quantity): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $step = $factory->createProductStockStep();
        $step->resetCache();

        return $this->tester->executeImportStepAfterValidation(
            $step,
            $this->tester->createImportStepRequest(
                [static::CSV_ROW_NUMBER => [static::COLUMN_ABSTRACT_SKU => $abstractSku, static::COLUMN_CONCRETE_SKU => $concreteSku, static::COLUMN_STOCK_WAREHOUSE1 => $quantity]],
                [static::COLUMN_STOCK_WAREHOUSE1 => static::PROPERTY_NAME_STOCK_WAREHOUSE1_IN_FILE],
            ),
            [$factory->createProductStockValidator()],
        );
    }
}
