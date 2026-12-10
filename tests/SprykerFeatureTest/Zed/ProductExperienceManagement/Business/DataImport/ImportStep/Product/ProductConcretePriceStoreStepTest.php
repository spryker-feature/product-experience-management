<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductStoreQuery;
use Spryker\Zed\PriceProduct\Dependency\PriceProductEvents;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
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
 * @group ProductConcretePriceStoreStepTest
 * Add your own group annotations below this line
 */
class ProductConcretePriceStoreStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_PRICE_DEFAULT_GROSS = 'price.default.de.eur.gross';

    protected const string COLUMN_PRICE_DEFAULT_NET = 'price.default.de.eur.net';

    protected const string COLUMN_PRICE_ORIGINAL_GROSS = 'price.original.de.eur.gross';

    protected const int CSV_ROW_NUMBER = 2;

    protected ProductExperienceManagementBusinessTester $tester;

    public function testWritesTheAmountOfAConcreteRowToTheStorePriceOfTheConcreteProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = [
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_PRICE_DEFAULT_GROSS => '1990',
        ];
        $this->executePriceStep($row);

        // Act
        $response = $this->executeStep($row);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $priceProductStoreEntity = SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())
            ->endUse()
            ->findOne();
        $this->assertNotNull($priceProductStoreEntity);
        $this->assertSame(1990, (int)$priceProductStoreEntity->getGrossPrice());
        $this->assertSame(
            PriceProductEvents::PRICE_CONCRETE_PUBLISH,
            $response->getPublishEvents()->offsetGet(0)->getEventName(),
        );
    }

    public function testAnEmptyGroupOfAnotherPriceTypeKeepsThePriceOfTheFilledType(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = $this->buildConcreteRow($productConcreteTransfer->getAbstractSkuOrFail(), $productConcreteTransfer->getSkuOrFail(), '9999') + [static::COLUMN_PRICE_ORIGINAL_GROSS => ''];
        $this->executePriceStep($row);

        // Act
        $this->executeStep($row);

        // Assert
        $this->assertSame(9999, $this->findConcreteGrossPrice($productConcreteTransfer->getIdProductConcreteOrFail()), 'the empty Original group of a product without an Original price does not touch the Default price');
    }

    public function testSkipsAnAbstractRow(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_PRICE_DEFAULT_GROSS => '1990',
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getPublishEvents());
    }

    /**
     * @dataProvider priceFormatDataProvider
     */
    public function testWritesTheAmountOfAConcreteRowInTheJobPriceFormatAsCents(string $priceFormat, string $amount): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = $this->buildConcreteRow($productConcreteTransfer->getAbstractSkuOrFail(), $productConcreteTransfer->getSkuOrFail(), $amount);
        $this->executePriceStep($row);

        // Act
        $response = $this->executeStep($row, [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => $priceFormat]]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame(125050, $this->findConcreteGrossPrice($productConcreteTransfer->getIdProductConcreteOrFail()));
    }

    /**
     * @return array<string, array<string>>
     */
    public function priceFormatDataProvider(): array
    {
        return [
            'decimal point' => [ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT, '1250.50'],
            'decimal comma' => [ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA, '1250,50'],
            'cents' => [ProductExperienceManagementConfig::PRICE_FORMAT_CENTS, '125050'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function buildConcreteRow(string $abstractSku, string $concreteSku, string $grossAmount): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => $abstractSku,
            static::COLUMN_CONCRETE_SKU => $concreteSku,
            static::COLUMN_PRICE_DEFAULT_GROSS => $grossAmount,
        ];
    }

    protected function findConcreteGrossPrice(int $idProduct): ?int
    {
        $priceProductStoreEntity = SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProduct($idProduct)
            ->endUse()
            ->findOne();

        return $priceProductStoreEntity?->getGrossPrice() !== null ? (int)$priceProductStoreEntity->getGrossPrice() : null;
    }

    public function testAnEmptyCellClearsItsPriceAndAMissingColumnKeepsTheOther(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = [
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_PRICE_DEFAULT_GROSS => '1990',
            static::COLUMN_PRICE_DEFAULT_NET => '1500',
        ];
        $this->executePriceStep($row);
        $this->executeStep($row);
        $newProductConcreteTransfer = $this->tester->haveProduct();
        $newProductRow = [
            static::COLUMN_ABSTRACT_SKU => $newProductConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $newProductConcreteTransfer->getSkuOrFail(),
            static::COLUMN_PRICE_DEFAULT_GROSS => '',
            static::COLUMN_PRICE_DEFAULT_NET => '',
        ];
        $this->executePriceStep([static::COLUMN_PRICE_DEFAULT_GROSS => '1'] + $newProductRow);

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_PRICE_DEFAULT_GROSS => '',
        ]);
        $newProductResponse = $this->executeStep($newProductRow);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertTrue($newProductResponse->getIsSuccessful());
        $priceProductStoreEntity = SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())
            ->endUse()
            ->findOne();
        $this->assertNotNull($priceProductStoreEntity);
        $this->assertNull($priceProductStoreEntity->getGrossPrice(), 'an empty cell clears the price, as the Back Office does');
        $this->assertSame(1500, (int)$priceProductStoreEntity->getNetPrice(), 'a missing column keeps the price');
        $this->assertSame(0, SpyPriceProductStoreQuery::create()->usePriceProductQuery()->filterByFkProduct($newProductConcreteTransfer->getIdProductConcreteOrFail())->endUse()->count(), 'empty cells create no price');
    }

    /**
     * @param array<string, string> $row
     */
    protected function executePriceStep(array $row): void
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $priceStep = $factory->createProductConcretePriceStep();
        $priceStep->resetCache();
        $priceStep->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row]));
    }

    /**
     * @param array<string, string> $row
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    protected function executeStep(array $row, array $importJobConfiguration = []): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $step = $factory->createProductConcretePriceStoreStep();
        $step->resetCache();

        return $step->executeBatch(
            $this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row])->setImportJobConfiguration($importJobConfiguration),
        );
    }
}
