<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;

interface CustomerItemNumberUpdaterInterface
{
    public function updateCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;
}
