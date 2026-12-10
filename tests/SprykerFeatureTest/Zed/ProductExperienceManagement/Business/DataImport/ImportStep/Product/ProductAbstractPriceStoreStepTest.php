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
 * @group ProductAbstractPriceStoreStepTest
 * Add your own group annotations below this line
 */
class ProductAbstractPriceStoreStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_PRICE_DEFAULT_GROSS = 'price.default.de.eur.gross';

    protected const string COLUMN_PRICE_ORIGINAL_GROSS = 'price.original.de.eur.gross';

    protected const int CSV_ROW_NUMBER = 2;

    protected const string FILE_COLUMN_PRICE_DEFAULT_GROSS = 'Price (Default-DE-EUR-Gross)';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testWritesTheAmountOfAnAbstractRowToTheStorePriceOfTheAbstractProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = [
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_PRICE_DEFAULT_GROSS => '2490',
        ];
        $this->executePriceStep($row);

        // Act
        $response = $this->executeStep($row);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $priceProductStoreEntity = SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail())
            ->endUse()
            ->findOne();
        $this->assertNotNull($priceProductStoreEntity);
        $this->assertSame(2490, (int)$priceProductStoreEntity->getGrossPrice());
        $this->assertSame(
            PriceProductEvents::PRICE_ABSTRACT_PUBLISH,
            $response->getPublishEvents()->offsetGet(0)->getEventName(),
        );
    }

    public function testAnEmptyGroupOfAnotherPriceTypeKeepsThePriceOfTheFilledType(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = $this->buildAbstractRow($productConcreteTransfer->getAbstractSkuOrFail(), '9999') + [static::COLUMN_PRICE_ORIGINAL_GROSS => ''];
        $this->executePriceStep($row);

        // Act
        $this->executeStep($row);

        // Assert
        $this->assertSame(9999, $this->findAbstractGrossPrice($productConcreteTransfer->getFkProductAbstractOrFail()), 'the empty Original group of a product without an Original price does not touch the Default price');
    }

    public function testSkipsAConcreteRow(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();

        // Act
        $response = $this->executeStep([
            static::COLUMN_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            static::COLUMN_CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            static::COLUMN_PRICE_DEFAULT_GROSS => '2490',
        ]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getPublishEvents());
    }

    /**
     * @dataProvider priceFormatDataProvider
     */
    public function testWritesTheAmountInTheJobPriceFormatAsCents(string $priceFormat, string $amount): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = $this->buildAbstractRow($productConcreteTransfer->getAbstractSkuOrFail(), $amount);
        $this->executePriceStep($row);

        // Act
        $response = $this->executeStep($row, [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => $priceFormat]]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame(125050, $this->findAbstractGrossPrice($productConcreteTransfer->getFkProductAbstractOrFail()));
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

    public function testKeepsTheIntCastForAJobWithoutConfiguration(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = $this->buildAbstractRow($productConcreteTransfer->getAbstractSkuOrFail(), '12.5');
        $this->executePriceStep($row);

        // Act
        $response = $this->executeStep($row);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getErrors());
        $this->assertSame(12, $this->findAbstractGrossPrice($productConcreteTransfer->getFkProductAbstractOrFail()));
    }

    /**
     * @dataProvider surroundingWhitespaceAmountDataProvider
     */
    public function testAcceptsAnAmountWithSurroundingWhitespaceAndWritesItTrimmed(string $amount): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $row = $this->buildAbstractRow($productConcreteTransfer->getAbstractSkuOrFail(), $amount);
        $this->executePriceStep($row);

        // Act
        $response = $this->executeStep($row, [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT]]);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getErrors());
        $this->assertSame(1250, $this->findAbstractGrossPrice($productConcreteTransfer->getFkProductAbstractOrFail()));
    }

    /**
     * @return array<string, array<string>>
     */
    public function surroundingWhitespaceAmountDataProvider(): array
    {
        return [
            'surrounding spaces' => [' 12.50 '],
            'trailing line break' => ["12.50\n"],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function buildAbstractRow(string $abstractSku, string $grossAmount): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => $abstractSku,
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_PRICE_DEFAULT_GROSS => $grossAmount,
        ];
    }

    protected function findAbstractGrossPrice(int $idProductAbstract): ?int
    {
        $priceProductStoreEntity = SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProductAbstract($idProductAbstract)
            ->endUse()
            ->findOne();

        return $priceProductStoreEntity?->getGrossPrice() !== null ? (int)$priceProductStoreEntity->getGrossPrice() : null;
    }

    /**
     * @param array<string, string> $row
     */
    protected function executePriceStep(array $row): void
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $priceStep = $factory->createProductAbstractPriceStep();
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
        $step = $factory->createProductAbstractPriceStoreStep();
        $step->resetCache();

        $importStepRequestTransfer = $this->tester
            ->createImportStepRequest([static::CSV_ROW_NUMBER => $row], [static::COLUMN_PRICE_DEFAULT_GROSS => static::FILE_COLUMN_PRICE_DEFAULT_GROSS])
            ->setImportJobConfiguration($importJobConfiguration);

        return $step->executeBatch($importStepRequestTransfer);
    }
}
