<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;

interface CustomerItemNumberOwnerResolverInterface
{
    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function resolveOwners(
        ArrayObject $customerItemNumberTransfers,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer = null,
    ): ArrayObject;
}
