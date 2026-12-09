<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Sales;

use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SpySalesOrderEntityTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\SalesExtension\Dependency\Plugin\OrderExpanderPreSavePluginInterface;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class CustomerItemNumberOrderExpanderPreSavePlugin extends AbstractPlugin implements OrderExpanderPreSavePluginInterface
{
    /**
     * {@inheritDoc}
     * - Resolves the customer item number owner from the company user of the quote customer and the configured
     *   customer item number owner level.
     * - Sets `Item.customerItemNumber` on every quote item that has no `idSalesOrderItem`, to the item number of
     *   that owner or to `null`, with one batched read, so the order items the next saver writes carry the
     *   mapping valid at placement.
     * - Leaves an item that already carries an `idSalesOrderItem` untouched, so an order amendment cannot rewrite
     *   the number a line was given at placement.
     * - Sets `null` on every new item when no owner can be resolved.
     * - Reads nothing when the quote carries no new item.
     * - Leaves `SpySalesOrderEntity` unchanged. The owner is not stored on the order.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\SpySalesOrderEntityTransfer $salesOrderEntityTransfer
     * @param \Generated\Shared\Transfer\QuoteTransfer $quoteTransfer
     *
     * @return \Generated\Shared\Transfer\SpySalesOrderEntityTransfer
     */
    public function expand(SpySalesOrderEntityTransfer $salesOrderEntityTransfer, QuoteTransfer $quoteTransfer): SpySalesOrderEntityTransfer
    {
        $this->getBusinessFactory()
            ->createSalesOrderCustomerItemNumberExpander()
            ->expandQuoteItemsWithCustomerItemNumbers($quoteTransfer);

        return $salesOrderEntityTransfer;
    }
}
