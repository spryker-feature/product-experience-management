<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataImport;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Spryker\Zed\DataImport\Dependency\Plugin\DataImportPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet\CustomerItemNumberDataSetInterface;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 *
 * @SuppressWarnings("PHPMD.NewPluginExtensionModuleRule")
 */
class CustomerItemNumberDataImportPlugin extends AbstractPlugin implements DataImportPluginInterface
{
    /**
     * {@inheritDoc}
     * - Imports customer item numbers from a CSV file with the columns `owner`, `concrete_sku`, `customer_item_number`
     *   and, at owner level `customer`, `company_key`.
     * - `owner` is the company key, the company business unit key or the customer reference, by the configured owner level.
     * - Creates the mapping of the owner and the concrete product, or replaces the item number of an existing mapping.
     * - Never deletes mappings.
     * - Commits each row alone: a row with an unknown owner, an unknown SKU, an invalid or duplicate item number,
     *   or a number above the limit per owner fails with an error; the other rows are imported.
     *
     * @api
     */
    public function import(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null): DataImporterReportTransfer
    {
        return $this->getBusinessFactory()
            ->getCustomerItemNumberDataImporter($dataImporterConfigurationTransfer)
            ->import($dataImporterConfigurationTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getImportType(): string
    {
        return CustomerItemNumberDataSetInterface::IMPORT_TYPE;
    }
}
