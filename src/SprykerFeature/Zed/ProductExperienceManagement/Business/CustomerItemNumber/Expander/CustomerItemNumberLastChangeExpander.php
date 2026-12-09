<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander;

use ArrayObject;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;

class CustomerItemNumberLastChangeExpander implements CustomerItemNumberLastChangeExpanderInterface
{
    public function __construct(
        protected CompanyUserFacadeInterface $companyUserFacade,
        protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository,
    ) {
    }

    public function expand(ArrayObject $customerItemNumberTransfers, ?int $idCompanyUser, ?string $defaultSource = null): ArrayObject
    {
        if ($idCompanyUser === null) {
            return $this->expandWithDefaultSource($customerItemNumberTransfers, $defaultSource);
        }

        $updatedBy = $this->findCompanyUserName($idCompanyUser);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $customerItemNumberTransfer
                ->setSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT)
                ->setUpdatedBy($updatedBy);
        }

        return $customerItemNumberTransfers;
    }

    /**
     * `updatedBy` is left exactly as the caller gave it, `null` included. Every write that knows who acted
     * names them before reaching here - the Back Office through its own last-change expander, the storefront
     * through the branch above, the importer by writing an empty name - so a `null` arriving here means the
     * caller holds no name to record, and inventing one is not this expander's call.
     *
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function expandWithDefaultSource(ArrayObject $customerItemNumberTransfers, ?string $defaultSource): ArrayObject
    {
        if ($defaultSource === null) {
            return $customerItemNumberTransfers;
        }

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getSource() === null) {
                $customerItemNumberTransfer->setSource($defaultSource);
            }
        }

        return $customerItemNumberTransfers;
    }

    protected function findCompanyUserName(int $idCompanyUser): string
    {
        $idCustomer = $this->companyUserFacade->findCompanyUserById($idCompanyUser)?->getFkCustomer();

        if ($idCustomer === null) {
            return '';
        }

        return $this->productExperienceManagementRepository->findCustomerNameByIdCustomer($idCustomer) ?? '';
    }
}
