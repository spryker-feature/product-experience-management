<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Sales;

use Generated\Shared\Transfer\QueryJoinCollectionTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\SalesExtension\Dependency\Plugin\SearchOrderQueryExpanderPluginInterface;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class CustomerItemNumberOrderSearchQueryExpanderPlugin extends AbstractPlugin implements SearchOrderQueryExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns true when a filter field has the type `customerItemNumber`.
     *
     * @api
     *
     * @param array<\Generated\Shared\Transfer\FilterFieldTransfer> $filterFieldTransfers
     *
     * @return bool
     */
    public function isApplicable(array $filterFieldTransfers): bool
    {
        return $this->getBusinessFactory()
            ->createCustomerItemNumberOrderSearchQueryExpander()
            ->isApplicable($filterFieldTransfers);
    }

    /**
     * {@inheritDoc}
     * - Expands `QueryJoinCollection` with a join of the order items and a `LIKE` condition on
     *   `spy_sales_order_item.customer_item_number` for every filter field of the type `customerItemNumber`.
     * - Matches the item number stored on the order, not the current mapping of the company user.
     *
     * @api
     *
     * @param array<\Generated\Shared\Transfer\FilterFieldTransfer> $filterFieldTransfers
     * @param \Generated\Shared\Transfer\QueryJoinCollectionTransfer $queryJoinCollectionTransfer
     *
     * @return \Generated\Shared\Transfer\QueryJoinCollectionTransfer
     */
    public function expand(
        array $filterFieldTransfers,
        QueryJoinCollectionTransfer $queryJoinCollectionTransfer
    ): QueryJoinCollectionTransfer {
        return $this->getBusinessFactory()
            ->createCustomerItemNumberOrderSearchQueryExpander()
            ->expandQueryJoinCollection($filterFieldTransfers, $queryJoinCollectionTransfer);
    }
}
