<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberCompanyUserFinder implements CustomerItemNumberCompanyUserFinderInterface
{
    public function __construct(protected readonly CompanyUserClientInterface $companyUserClient)
    {
    }

    public function findCompanyUser(array $requestParameters = []): ?CompanyUserTransfer
    {
        $customerTransfer = $requestParameters[ProductExperienceManagementConfig::REQUEST_PARAMETER_CUSTOMER] ?? null;
        $companyUserTransfer = $customerTransfer instanceof CustomerTransfer ? $customerTransfer->getCompanyUserTransfer() : null;

        if ($companyUserTransfer !== null) {
            return $companyUserTransfer;
        }

        return $this->companyUserClient->findCompanyUser();
    }
}
