<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataExport\ExportStep;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductStoreQuery;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ExportStep
 * @group ProductPriceExportStepTest
 * Add your own group annotations below this line
 */
class ProductPriceExportStepTest extends Unit
{
    protected const string EXPORT_COLUMN_PRICE_DEFAULT_GROSS = 'Price (Default-DE-EUR-Gross)';

    protected const string IMPORT_COLUMN_PRICE_DEFAULT_GROSS = 'price.default.de.eur.gross';

    protected const int CSV_ROW_NUMBER = 2;

    protected ProductExperienceManagementBusinessTester $tester;

    /**
     * @dataProvider priceFormatDataProvider
     *
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    public function testExportsTheStorePriceInTheJobPriceFormatAndTheValueReimportsUnchanged(array $importJobConfiguration, string $expectedAmount): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->importAbstractGrossPrice($productConcreteTransfer->getAbstractSkuOrFail(), '125050', []);
        $exportStepRequestTransfer = $this->createAbstractRowExportStepRequest($productConcreteTransfer, $importJobConfiguration);

        // Act
        $rows = $this->getFactory()->createProductPriceExportStep()->exportRows($exportStepRequestTransfer);

        // Assert
        $this->assertSame($expectedAmount, $rows[0][static::EXPORT_COLUMN_PRICE_DEFAULT_GROSS]);
        $importStepResponseTransfer = $this->importAbstractGrossPrice($productConcreteTransfer->getAbstractSkuOrFail(), $expectedAmount, $importJobConfiguration);
        $this->assertTrue($importStepResponseTransfer->getIsSuccessful());
        $this->assertSame(125050, $this->findAbstractGrossPrice($productConcreteTransfer->getFkProductAbstractOrFail()));
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function priceFormatDataProvider(): array
    {
        return [
            'decimal point' => [[ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT]], '1250.50'],
            'decimal comma' => [[ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA]], '1250,50'],
            'cents' => [[ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => ProductExperienceManagementConfig::PRICE_FORMAT_CENTS]], '125050'],
            'no configuration' => [[], '125050'],
        ];
    }

    public function testExportsTheStorePriceOfAConcreteRowInTheJobPriceFormat(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->importConcreteGrossPrice($productConcreteTransfer->getAbstractSkuOrFail(), $productConcreteTransfer->getSkuOrFail(), '125050');
        $exportStepRequestTransfer = $this->createConcreteRowExportStepRequest(
            $productConcreteTransfer,
            [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA]],
        );

        // Act
        $rows = $this->getFactory()->createProductPriceExportStep()->exportRows($exportStepRequestTransfer);

        // Assert
        $this->assertSame('1250,50', $rows[0][static::EXPORT_COLUMN_PRICE_DEFAULT_GROSS]);
    }

    /**
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    protected function createAbstractRowExportStepRequest(
        ProductConcreteTransfer $productConcreteTransfer,
        array $importJobConfiguration
    ): ExportStepRequestTransfer {
        return (new ExportStepRequestTransfer())
            ->setColumns(['Abstract SKU', 'Concrete SKU', static::EXPORT_COLUMN_PRICE_DEFAULT_GROSS])
            ->setRows([[
                'Abstract SKU' => $productConcreteTransfer->getAbstractSkuOrFail(),
                'Concrete SKU' => '',
                '_id_product_abstract' => (string)$productConcreteTransfer->getFkProductAbstractOrFail(),
            ]])
            ->setImportJobConfiguration($importJobConfiguration);
    }

    /**
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    protected function createConcreteRowExportStepRequest(
        ProductConcreteTransfer $productConcreteTransfer,
        array $importJobConfiguration
    ): ExportStepRequestTransfer {
        return (new ExportStepRequestTransfer())
            ->setColumns(['Abstract SKU', 'Concrete SKU', static::EXPORT_COLUMN_PRICE_DEFAULT_GROSS])
            ->setRows([[
                'Abstract SKU' => $productConcreteTransfer->getAbstractSkuOrFail(),
                'Concrete SKU' => $productConcreteTransfer->getSkuOrFail(),
                '_id_product' => (string)$productConcreteTransfer->getIdProductConcreteOrFail(),
            ]])
            ->setImportJobConfiguration($importJobConfiguration);
    }

    /**
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    protected function importAbstractGrossPrice(string $abstractSku, string $grossAmount, array $importJobConfiguration): ImportStepResponseTransfer
    {
        $importStepRequestTransfer = (new ImportStepRequestTransfer())
            ->setImportType(ProductExperienceManagementConfig::IMPORT_TYPE_PRODUCT_CSV)
            ->setRows([static::CSV_ROW_NUMBER => ['abstract_sku' => $abstractSku, 'concrete_sku' => '', static::IMPORT_COLUMN_PRICE_DEFAULT_GROSS => $grossAmount]])
            ->setImportJobConfiguration($importJobConfiguration);

        $importStepResponseTransfer = $this->getFactory()->createProductPriceValidationStep()->executeBatch($importStepRequestTransfer);

        $this->executeStepsWithEmptyCache(
            $importStepRequestTransfer,
            $this->getFactory()->createProductAbstractPriceStep(),
            $this->getFactory()->createProductAbstractPriceStoreStep(),
        );

        return $importStepResponseTransfer;
    }

    protected function importConcreteGrossPrice(string $abstractSku, string $concreteSku, string $grossAmount): void
    {
        $importStepRequestTransfer = (new ImportStepRequestTransfer())
            ->setImportType(ProductExperienceManagementConfig::IMPORT_TYPE_PRODUCT_CSV)
            ->setRows([static::CSV_ROW_NUMBER => ['abstract_sku' => $abstractSku, 'concrete_sku' => $concreteSku, static::IMPORT_COLUMN_PRICE_DEFAULT_GROSS => $grossAmount]]);

        $this->executeStepsWithEmptyCache(
            $importStepRequestTransfer,
            $this->getFactory()->createProductConcretePriceStep(),
            $this->getFactory()->createProductConcretePriceStoreStep(),
        );
    }

    protected function executeStepsWithEmptyCache(ImportStepRequestTransfer $importStepRequestTransfer, ImportStepInterface ...$importSteps): void
    {
        foreach ($importSteps as $importStep) {
            if ($importStep instanceof CacheResettableImportStepInterface) {
                $importStep->resetCache();
            }

            $importStep->executeBatch($importStepRequestTransfer);
        }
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

    protected function getFactory(): ProductExperienceManagementBusinessFactory
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $productExperienceManagementBusinessFactory */
        $productExperienceManagementBusinessFactory = $this->tester->getFactory();

        return $productExperienceManagementBusinessFactory;
    }
}
