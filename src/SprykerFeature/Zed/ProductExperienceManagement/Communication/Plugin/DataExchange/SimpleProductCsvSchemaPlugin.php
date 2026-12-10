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
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Job type for simple products: one CSV row describes an abstract product together with its single concrete product,
 * so `Abstract SKU`, `Concrete SKU`, `Approval Status` and `Product Status` are required columns. The columns are those of
 * {@link ProductCsvSchemaPlugin} (`Approval Status` is the abstract status, `Product Status` the concrete status). The first step rejects the
 * rows that are no simple product (an abstract product with another concrete product, a concrete product of another
 * abstract product, the same abstract product twice in a batch) and removes them from the batch; the product CSV
 * import steps then process every remaining row as the abstract and the concrete product.
 *
 * {@inheritDoc}
 *
 * @api
 *
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 */
class SimpleProductCsvSchemaPlugin extends AbstractPlugin implements ImportSchemaPluginInterface, ExportSchemaPluginInterface
{
    protected const string TYPE = ProductExperienceManagementConfig::IMPORT_TYPE_SIMPLE_PRODUCT_CSV;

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
        return $this->getBusinessFactory()->createSimpleProductImportSteps();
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
        return $this->getBusinessFactory()->createSimpleProductExportSteps();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<array{property_name_in_file: string, system_property_name: string, is_required?: bool}>
     */
    public function getSchema(): array
    {
        return [
            ['property_name_in_file' => 'Abstract SKU', 'system_property_name' => 'abstract_sku', 'is_required' => true],
            ['property_name_in_file' => 'Concrete SKU', 'system_property_name' => 'concrete_sku', 'is_required' => true],
            ['property_name_in_file' => 'Approval Status', 'system_property_name' => 'approval_status', 'is_required' => true],
            ['property_name_in_file' => 'Product Status', 'system_property_name' => 'product_status', 'is_required' => true],
            ['property_name_in_file' => 'Merchant', 'system_property_name' => 'merchant'],
            ['property_name_in_file' => 'Stores', 'system_property_name' => 'stores'],
            ['property_name_in_file' => 'Name ({locale})', 'system_property_name' => 'name.{locale}'],
            ['property_name_in_file' => 'Description ({locale})', 'system_property_name' => 'description.{locale}'],
            ['property_name_in_file' => 'Categories', 'system_property_name' => 'categories'],
            ['property_name_in_file' => 'Tax Set Name', 'system_property_name' => 'tax_set_name'],
            ['property_name_in_file' => 'URL ({locale})', 'system_property_name' => 'url.{locale}'],
            ['property_name_in_file' => 'Attributes ({locale})', 'system_property_name' => 'attributes.{locale}'],
            ['property_name_in_file' => 'Stock ({warehouse})', 'system_property_name' => 'stock.{warehouse}'],
            ['property_name_in_file' => 'Shipment Types', 'system_property_name' => 'shipment_types'],
            ['property_name_in_file' => 'Price ({price_mode}-{store}-{currency}-{price_dimension})', 'system_property_name' => 'price.{price_mode}.{store}.{currency}.{price_dimension}'],
            ['property_name_in_file' => 'Image {size} ({locale}-{sort_order})', 'system_property_name' => 'images.{size}.{locale}.{sort_order}'],
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getExportDataProvider(): ExportDataProviderInterface
    {
        return $this->getBusinessFactory()->createSimpleProductExportDataProvider();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return $this->getBusinessFactory()->createExportPlaceholderProvider();
    }
}
