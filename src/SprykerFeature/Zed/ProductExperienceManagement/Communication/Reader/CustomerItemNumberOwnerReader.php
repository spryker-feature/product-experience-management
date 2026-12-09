<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\Company\Business\CompanyFacadeInterface;
use Spryker\Zed\CompanyBusinessUnit\Business\CompanyBusinessUnitFacadeInterface;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerNameFormatterInterface;

class CustomerItemNumberOwnerReader implements CustomerItemNumberOwnerReaderInterface
{
    public function __construct(
        protected CompanyFacadeInterface $companyFacade,
        protected CompanyBusinessUnitFacadeInterface $companyBusinessUnitFacade,
        protected CustomerFacadeInterface $customerFacade,
        protected CustomerNameFormatterInterface $customerNameFormatter,
    ) {
    }

    public function findCompanyName(?int $idCompany): ?string
    {
        if ($idCompany === null) {
            return null;
        }

        return $this->companyFacade->findCompanyById($idCompany)?->getNameOrFail();
    }

    public function findBusinessUnitName(?int $idCompanyBusinessUnit): ?string
    {
        if ($idCompanyBusinessUnit === null) {
            return null;
        }

        return $this->companyBusinessUnitFacade
            ->findCompanyBusinessUnitById($idCompanyBusinessUnit)?->getNameOrFail();
    }

    public function findCustomerName(?int $idCustomer): ?string
    {
        if ($idCustomer === null) {
            return null;
        }

        $customerTransfer = $this->customerFacade->findCustomerById(
            (new CustomerTransfer())->setIdCustomer($idCustomer),
        );

        if ($customerTransfer === null) {
            return null;
        }

        return $this->customerNameFormatter->format(
            $customerTransfer->getFirstName(),
            $customerTransfer->getLastName(),
            $customerTransfer->getEmail(),
        );
    }
}
