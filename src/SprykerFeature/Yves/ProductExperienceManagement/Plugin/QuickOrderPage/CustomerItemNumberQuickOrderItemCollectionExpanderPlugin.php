<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Plugin\QuickOrderPage;

use Spryker\Yves\Kernel\AbstractPlugin;
use SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemCollectionExpanderPluginInterface;

/**
 * @method \SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberQuickOrderItemCollectionExpanderPlugin extends AbstractPlugin implements QuickOrderItemCollectionExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Finds the customer item numbers of the owner of the current company user that are equal to the item SKUs (trimmed, case-insensitive).
     * - Replaces a matched item with an item that has the SKU of the mapped product concrete and the same quantity.
     * - Keeps the original item after it when the value is also the SKU of another product concrete, so both products are shown.
     * - Keeps an unmatched item unchanged, so an unknown value gets the standard "product not found" message.
     * - Reads all item numbers with one owner flag read and one search request; reads the SKUs only for the matched values.
     * - Returns the items unchanged without a company user.
     *
     * @api
     *
     * @param list<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return list<\Generated\Shared\Transfer\QuickOrderItemTransfer>
     */
    public function expand(array $quickOrderItemTransfers): array
    {
        return $this->getFactory()
            ->createQuickOrderItemExpander()
            ->expandQuickOrderItems($quickOrderItemTransfers);
    }
}
