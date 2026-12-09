<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;

class CustomerItemNumberOwnerResolver implements CustomerItemNumberOwnerResolverInterface
{
    public function __construct(
        protected readonly ProductExperienceManagementServiceInterface $productExperienceManagementService,
    ) {
    }

    public function findOwnerKey(CompanyUserTransfer $companyUserTransfer): ?string
    {
        $customerItemNumberOwnerTransfer = (new CustomerItemNumberOwnerTransfer())
            ->setIdCompany($companyUserTransfer->getFkCompany())
            ->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnit())
            ->setIdCustomer($companyUserTransfer->getFkCustomer() ?? $companyUserTransfer->getCustomer()?->getIdCustomer());

        return $this->productExperienceManagementService
            ->buildCustomerItemNumberOwner($customerItemNumberOwnerTransfer)
            ->getOwnerKey();
    }
}
