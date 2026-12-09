<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner;

use Generated\Shared\Transfer\CompanyUserTransfer;

interface CustomerItemNumberCompanyUserFinderInterface
{
    /**
     * @param array<string, mixed> $requestParameters
     */
    public function findCompanyUser(array $requestParameters = []): ?CompanyUserTransfer;
}
