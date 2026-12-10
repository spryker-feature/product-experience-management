<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange;

use Codeception\Test\Unit;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\Category\CategoryExportDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Category\CategoryCoreExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Category\CategoryImageExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category\CategoryImageStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category\CategoryValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category\CategoryWriteStep;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\CategoryCsvSchemaPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Plugin
 * @group CategoryCsvSchemaPluginTest
 * Add your own group annotations below this line
 */
class CategoryCsvSchemaPluginTest extends Unit
{
    protected const string TYPE = 'category-csv-import';

    protected const string PLACEHOLDER_LOCALE = 'locale';

    protected const string PLACEHOLDER_IMAGE_LOCALE = 'image_locale';

    protected const string PLACEHOLDER_SORT_ORDER = 'sort_order';

    protected const string IMAGE_LOCALE_DEFAULT = 'Default';

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testHasTheCategoryCsvImportType(): void
    {
        // Arrange
        $plugin = new CategoryCsvSchemaPlugin();

        // Act
        $type = $plugin->getType();

        // Assert
        $this->assertSame(static::TYPE, $type);
    }

    public function testSchemaStartsWithTheCategoryKeyAndEndsWithTheImageColumns(): void
    {
        // Arrange
        $plugin = new CategoryCsvSchemaPlugin();

        // Act
        $schema = $plugin->getSchema();

        // Assert
        $this->assertSame(['property_name_in_file' => 'Category Code', 'system_property_name' => 'category_code', 'is_required' => true], $schema[0]);
        $this->assertSame(['property_name_in_file' => 'Image Large ({image_locale}-{sort_order})', 'system_property_name' => 'image_large.{image_locale}.{sort_order}'], end($schema));
        $this->assertCount(16, $schema);
    }

    public function testImportStepsAreValidationThenWriteThenImages(): void
    {
        // Act
        $steps = (new CategoryCsvSchemaPlugin())->getImportSteps();

        // Assert
        $this->assertSame(
            [CategoryValidationStep::class, CategoryWriteStep::class, CategoryImageStep::class],
            array_map(static fn (object $step): string => $step::class, $steps),
        );
    }

    public function testExportIsSeededByCategoryAndFilledByTheCoreAndImageSteps(): void
    {
        // Arrange
        $plugin = new CategoryCsvSchemaPlugin();

        // Act
        $exportSteps = $plugin->getExportSteps();

        // Assert
        $this->assertInstanceOf(CategoryExportDataProvider::class, $plugin->getExportDataProvider());
        $this->assertSame([CategoryCoreExportStep::class, CategoryImageExportStep::class], array_map(static fn (object $step): string => $step::class, $exportSteps));
    }

    public function testPlaceholderValuesListTheLocalesTheImageLocalesWithDefaultAndTheImageNumbers(): void
    {
        // Act
        $placeholderValues = (new CategoryCsvSchemaPlugin())->getPlaceholderProvider()->getPlaceholderValues();

        // Assert
        $this->assertSame([static::PLACEHOLDER_LOCALE, static::PLACEHOLDER_IMAGE_LOCALE, static::PLACEHOLDER_SORT_ORDER], array_keys($placeholderValues));
        $this->assertContains('EN-US', $placeholderValues[static::PLACEHOLDER_LOCALE]);
        $this->assertSame([...$placeholderValues[static::PLACEHOLDER_LOCALE], static::IMAGE_LOCALE_DEFAULT], $placeholderValues[static::PLACEHOLDER_IMAGE_LOCALE]);
        $this->assertSame('1', $placeholderValues[static::PLACEHOLDER_SORT_ORDER][0]);
    }
}
