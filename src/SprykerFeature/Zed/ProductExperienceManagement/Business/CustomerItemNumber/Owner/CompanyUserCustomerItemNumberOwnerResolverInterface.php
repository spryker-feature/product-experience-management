<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;

interface CompanyUserCustomerItemNumberOwnerResolverInterface
{
    public function resolveOwner(int $idCompanyUser): CustomerItemNumberOwnerTransfer;
}
