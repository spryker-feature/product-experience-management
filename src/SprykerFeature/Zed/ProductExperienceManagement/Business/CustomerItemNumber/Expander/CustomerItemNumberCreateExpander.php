<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander;

use ArrayObject;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberCreateExpander implements CustomerItemNumberCreateExpanderInterface
{
    public function __construct(
        protected InactiveCustomerItemNumberExpanderInterface $inactiveCustomerItemNumberExpander,
        protected CustomerItemNumberLastChangeExpanderInterface $customerItemNumberLastChangeExpander,
    ) {
    }

    public function expand(ArrayObject $customerItemNumberTransfers, ?int $idCompanyUser): ArrayObject
    {
        $customerItemNumberTransfers = $this->inactiveCustomerItemNumberExpander->expand($customerItemNumberTransfers);

        return $this->customerItemNumberLastChangeExpander->expand(
            $customerItemNumberTransfers,
            $idCompanyUser,
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
        );
    }
}
