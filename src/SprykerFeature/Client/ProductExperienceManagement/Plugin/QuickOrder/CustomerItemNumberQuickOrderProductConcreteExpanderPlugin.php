<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\QuickOrder;

use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\QuickOrderExtension\Dependency\Plugin\ProductConcreteExpanderPluginInterface;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberQuickOrderProductConcreteExpanderPlugin extends AbstractPlugin implements ProductConcreteExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Sets `ProductConcreteTransfer.customerItemNumber` to the customer item number of the owner of the current company user.
     * - Reads the item numbers of all given product concretes with one owner flag read and one search request.
     * - Sets null when the product concrete has no item number, and reads nothing without a company user or product concrete ID.
     *
     * @api
     *
     * @param array<\Generated\Shared\Transfer\ProductConcreteTransfer> $productConcreteTransfers
     *
     * @return array<\Generated\Shared\Transfer\ProductConcreteTransfer>
     */
    public function expand(array $productConcreteTransfers): array
    {
        return $this->getFactory()
            ->createCustomerItemNumberProductConcreteExpander()
            ->expandProductConcreteTransfers($productConcreteTransfers);
    }
}
