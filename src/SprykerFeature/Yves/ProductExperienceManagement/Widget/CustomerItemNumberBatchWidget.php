<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Widget;

use Spryker\Yves\Kernel\Widget\AbstractWidget;

/**
 * @method \SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberBatchWidget extends AbstractWidget
{
    protected const string PARAMETER_CUSTOMER_ITEM_NUMBERS = 'customerItemNumbers';

    /**
     * @param iterable<\Generated\Shared\Transfer\ProductViewTransfer|\Generated\Shared\Transfer\ItemTransfer|array<string, mixed>> $productTransfers The items of a list, a quote or a quote request. An array element is a grouped bundle with the bundle product under the key `bundleProduct`.
     */
    public function __construct(iterable $productTransfers)
    {
        $this->addParameter(
            static::PARAMETER_CUSTOMER_ITEM_NUMBERS,
            $this->getFactory()->createCustomerItemNumberReader()->getCustomerItemNumbersIndexedByIdProductConcrete($productTransfers),
        );
    }

    /**
     * @return array<int, string> Item numbers of the owner of the current company user, indexed by the ID of the product concrete.
     */
    public function getCustomerItemNumbers(): array
    {
        return $this->getParameters()[static::PARAMETER_CUSTOMER_ITEM_NUMBERS];
    }

    public static function getName(): string
    {
        return 'CustomerItemNumberBatchWidget';
    }

    public static function getTemplate(): string
    {
        // The interface requires a template. The widget gives its data only through findWidget(): the badge template takes one number in `data.customerItemNumber`, and this widget exposes a map under `customerItemNumbers`, so rendering it with {% widget %} shows nothing.
        return '@ProductExperienceManagement/components/molecules/customer-item-number/customer-item-number.twig';
    }
}
