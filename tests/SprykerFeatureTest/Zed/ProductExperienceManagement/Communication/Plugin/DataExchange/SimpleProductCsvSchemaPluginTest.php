<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange;

use Codeception\Test\Unit;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\SimpleProduct\SimpleProductExportDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\SimpleProduct\SimpleProductCollapseExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductPriceValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\SimpleProduct\SimpleProductValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\ProductCsvSchemaPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\SimpleProductCsvSchemaPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Plugin
 * @group SimpleProductCsvSchemaPluginTest
 */
class SimpleProductCsvSchemaPluginTest extends Unit
{
    protected const string TYPE = 'simple-product-csv-import';

    protected const int NUMBER_OF_PRODUCT_CSV_IMPORT_STEPS = 20;

    protected const int NUMBER_OF_PRODUCT_CSV_EXPORT_STEPS = 10;

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testHasItsOwnType(): void
    {
        $this->assertSame(static::TYPE, (new SimpleProductCsvSchemaPlugin())->getType());
    }

    public function testSchemaIsTheProductSchemaWithRequiredConcreteSkuAndStatuses(): void
    {
        // Arrange
        $productSchema = (new ProductCsvSchemaPlugin())->getSchema();
        $productSchema[1]['is_required'] = true;
        $productSchema[2]['is_required'] = true;
        $productSchema[3]['is_required'] = true;

        // Act
        $schema = (new SimpleProductCsvSchemaPlugin())->getSchema();

        // Assert
        $this->assertSame($productSchema, $schema);
        $this->assertSame(['property_name_in_file' => 'Abstract SKU', 'system_property_name' => 'abstract_sku', 'is_required' => true], $schema[0]);
        $this->assertSame(['property_name_in_file' => 'Approval Status', 'system_property_name' => 'approval_status', 'is_required' => true], $schema[2]);
    }

    public function testImportStepsAreTheValidationStepFollowedByTheProductCsvImportStepsInTheSameOrder(): void
    {
        // Act
        $steps = (new SimpleProductCsvSchemaPlugin())->getImportSteps();

        // Assert
        $this->assertCount(static::NUMBER_OF_PRODUCT_CSV_IMPORT_STEPS + 1, $steps);
        $this->assertInstanceOf(SimpleProductValidationStep::class, $steps[0]);
        $this->assertSame(
            array_map(static fn (object $step): string => $step::class, (new ProductCsvSchemaPlugin())->getImportSteps()),
            array_map(static fn (object $step): string => $step::class, array_slice($steps, 1)),
            'the same product steps in the same order after the validation step',
        );
    }

    /**
     * @dataProvider schemaPluginDataProvider
     */
    public function testOnlyThePriceValidationStepDeclaresThePricesSection(ProductCsvSchemaPlugin|SimpleProductCsvSchemaPlugin $schemaPlugin): void
    {
        // Act
        $steps = $schemaPlugin->getImportSteps();

        // Assert
        $configurableSteps = array_values(array_filter($steps, static fn (object $step): bool => $step instanceof ConfigurableDataExchangeStepInterface));
        $this->assertCount(1, $configurableSteps);
        $this->assertInstanceOf(ProductPriceValidationStep::class, $configurableSteps[0]);
        $this->assertSame('prices', $configurableSteps[0]->getStepConfiguration()->getStepKeyOrFail());
    }

    /**
     * @return array<string, array<object>>
     */
    public function schemaPluginDataProvider(): array
    {
        return [
            'products-csv-import' => [new ProductCsvSchemaPlugin()],
            'simple-product-csv-import' => [new SimpleProductCsvSchemaPlugin()],
        ];
    }

    public function testExportStepsEndWithTheCollapseStep(): void
    {
        // Act
        $steps = (new SimpleProductCsvSchemaPlugin())->getExportSteps();

        // Assert
        $this->assertCount(static::NUMBER_OF_PRODUCT_CSV_EXPORT_STEPS + 1, $steps);
        $this->assertInstanceOf(SimpleProductCollapseExportStep::class, end($steps));
        $this->assertInstanceOf(SimpleProductExportDataProvider::class, (new SimpleProductCsvSchemaPlugin())->getExportDataProvider());
    }

    public function testSharesThePlaceholderProviderOfTheProductCsvImport(): void
    {
        $this->assertSame(
            (new ProductCsvSchemaPlugin())->getPlaceholderProvider()::class,
            (new SimpleProductCsvSchemaPlugin())->getPlaceholderProvider()::class,
        );
    }
}
