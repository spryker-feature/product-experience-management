<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Plugin\CustomerPage;

use Spryker\Yves\Kernel\AbstractPlugin;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerShop\Yves\CustomerPageExtension\Dependency\Plugin\OrderSearchTypeProviderPluginInterface;

/**
 * @method \SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberOrderSearchTypeProviderPlugin extends AbstractPlugin implements OrderSearchTypeProviderPluginInterface
{
    protected const string GLOSSARY_KEY_LABEL = 'product_experience_management.customer_item_number.label';

    /**
     * {@inheritDoc}
     * - Returns `customerItemNumber`, so the order history search offers the customer item number stored on the
     *   order items, next to the order reference, the item name and the item SKU.
     * - Labels it with the glossary key the module already ships for a customer item number.
     *
     * @api
     *
     * @return array<string, string> Label glossary keys indexed by order search type.
     */
    public function getSearchTypeGlossaryKeysIndexedBySearchType(): array
    {
        return [
            ProductExperienceManagementConfig::ORDER_SEARCH_TYPE_CUSTOMER_ITEM_NUMBER
                => static::GLOSSARY_KEY_LABEL,
        ];
    }
}
