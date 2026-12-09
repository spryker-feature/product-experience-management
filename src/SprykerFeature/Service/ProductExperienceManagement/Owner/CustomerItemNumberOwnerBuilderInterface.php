<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Service\ProductExperienceManagement\Owner;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;

interface CustomerItemNumberOwnerBuilderInterface
{
    public function buildCustomerItemNumberOwner(
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
    ): CustomerItemNumberOwnerTransfer;
}
