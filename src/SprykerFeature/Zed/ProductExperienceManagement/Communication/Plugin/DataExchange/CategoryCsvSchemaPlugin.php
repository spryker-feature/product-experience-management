<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange;

use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportSchemaPluginInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * {@inheritDoc}
 *
 * @api
 *
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class CategoryCsvSchemaPlugin extends AbstractPlugin implements ImportSchemaPluginInterface, ExportSchemaPluginInterface
{
    protected const string TYPE = 'category-csv-import';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getType(): string
    {
        return static::TYPE;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function getImportSteps(): array
    {
        return $this->getBusinessFactory()->createCategoryImportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function getExportSteps(): array
    {
        return $this->getBusinessFactory()->createCategoryExportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<int, array<string, string|bool>>
     */
    public function getSchema(): array
    {
        return [
            ['property_name_in_file' => 'Category Code', 'system_property_name' => 'category_code', 'is_required' => true],
            ['property_name_in_file' => 'Parent Category Code', 'system_property_name' => 'parent_category_code'],
            ['property_name_in_file' => 'Additional Parent Category Codes', 'system_property_name' => 'additional_parent_category_codes'],
            ['property_name_in_file' => 'Stores', 'system_property_name' => 'stores'],
            ['property_name_in_file' => 'Template', 'system_property_name' => 'template'],
            ['property_name_in_file' => 'Active', 'system_property_name' => 'is_active'],
            ['property_name_in_file' => 'In Menu', 'system_property_name' => 'is_in_menu'],
            ['property_name_in_file' => 'Clickable', 'system_property_name' => 'is_clickable'],
            ['property_name_in_file' => 'Searchable', 'system_property_name' => 'is_searchable'],
            ['property_name_in_file' => 'Sort Order', 'system_property_name' => 'sort_order'],
            ['property_name_in_file' => 'Name ({locale})', 'system_property_name' => 'name.{locale}'],
            ['property_name_in_file' => 'Meta Title ({locale})', 'system_property_name' => 'meta_title.{locale}'],
            ['property_name_in_file' => 'Meta Description ({locale})', 'system_property_name' => 'meta_description.{locale}'],
            ['property_name_in_file' => 'Meta Keywords ({locale})', 'system_property_name' => 'meta_keywords.{locale}'],
            ['property_name_in_file' => 'Image Small ({image_locale}-{sort_order})', 'system_property_name' => 'image_small.{image_locale}.{sort_order}'],
            ['property_name_in_file' => 'Image Large ({image_locale}-{sort_order})', 'system_property_name' => 'image_large.{image_locale}.{sort_order}'],
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getExportDataProvider(): ExportDataProviderInterface
    {
        return $this->getBusinessFactory()->createCategoryExportDataProvider();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return $this->getBusinessFactory()->createCategoryPlaceholderProvider();
    }
}
