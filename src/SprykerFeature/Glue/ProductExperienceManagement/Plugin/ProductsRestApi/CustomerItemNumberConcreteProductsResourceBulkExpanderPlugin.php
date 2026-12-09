<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Glue\ProductExperienceManagement\Plugin\ProductsRestApi;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Glue\Kernel\AbstractPlugin;
use Spryker\Glue\ProductsRestApiExtension\Dependency\Plugin\ConcreteProductsResourceBulkExpanderPluginInterface;

/**
 * @method \SprykerFeature\Glue\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberConcreteProductsResourceBulkExpanderPlugin extends AbstractPlugin implements ConcreteProductsResourceBulkExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Sets `customerItemNumber` on the concrete products that have an item number of the owner of the current company user.
     * - Reads the numbers of all given concrete products with one `ProductExperienceManagementClient::getCustomerItemNumberCollection()` call.
     * - Leaves the attributes unchanged for a guest and for a customer without a company user.
     * - Takes the owner from the company user of the given customer, see `CompanyUserIdentityRequestSubscriber`.
     *
     * @api
     *
     * @param array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer> $concreteProductsRestAttributesTransfers
     * @param \Generated\Shared\Transfer\CustomerTransfer|null $customerTransfer
     *
     * @return array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    public function expand(array $concreteProductsRestAttributesTransfers, ?CustomerTransfer $customerTransfer): array
    {
        return $this->getFactory()
            ->createConcreteProductsCustomerItemNumberExpander()
            ->expand($concreteProductsRestAttributesTransfers, $customerTransfer);
    }
}
