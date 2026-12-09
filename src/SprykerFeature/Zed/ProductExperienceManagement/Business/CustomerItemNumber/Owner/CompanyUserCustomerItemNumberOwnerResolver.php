<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;

class CompanyUserCustomerItemNumberOwnerResolver implements CompanyUserCustomerItemNumberOwnerResolverInterface
{
    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected ProductExperienceManagementServiceInterface $productExperienceManagementService,
    ) {
    }

    public function resolveOwner(int $idCompanyUser): CustomerItemNumberOwnerTransfer
    {
        $companyUserTransfer = $this->companyUserFacade->findCompanyUserById($idCompanyUser);

        if ($companyUserTransfer === null || !$companyUserTransfer->getIsActive()) {
            return new CustomerItemNumberOwnerTransfer();
        }

        return $this->productExperienceManagementService->buildCustomerItemNumberOwner(
            (new CustomerItemNumberOwnerTransfer())
                ->setIdCompany($companyUserTransfer->getFkCompany())
                ->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnit())
                ->setIdCustomer($companyUserTransfer->getFkCustomer()),
        );
    }
}
