<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher;

use Generated\Shared\Transfer\CustomerItemNumberSearchTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberSearchMapperInterface
{
    public function mapCustomerItemNumberTransferToCustomerItemNumberSearchTransfer(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        CustomerItemNumberSearchTransfer $customerItemNumberSearchTransfer,
    ): CustomerItemNumberSearchTransfer;

    /**
     * @param array<string, mixed> $searchData
     */
    public function findOwnerKeyInSearchData(array $searchData): ?string;
}
