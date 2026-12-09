<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Service\ProductExperienceManagement\Owner;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Spryker\Shared\Log\LoggerTrait;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

class CustomerItemNumberOwnerBuilder implements CustomerItemNumberOwnerBuilderInterface
{
    use LoggerTrait;

    protected const string OWNER_KEY_PATTERN_COMPANY = 'c%d';

    protected const string OWNER_KEY_PATTERN_COMPANY_BUSINESS_UNIT = 'bu%d';

    protected const string OWNER_KEY_PATTERN_CUSTOMER = 'c%d-cu%d';

    public function __construct(protected ProductExperienceManagementConfig $productExperienceManagementConfig)
    {
    }

    public function buildCustomerItemNumberOwner(
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
    ): CustomerItemNumberOwnerTransfer {
        $ownerLevel = $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel();

        if (!in_array($ownerLevel, SharedProductExperienceManagementConfig::SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS, true)) {
            $this->getLogger()->error(sprintf('The customer item number owner level "%s" is not supported.', $ownerLevel));

            return new CustomerItemNumberOwnerTransfer();
        }

        return match ($ownerLevel) {
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY => $this->buildCompanyOwner($customerItemNumberOwnerTransfer),
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT => $this->buildCompanyBusinessUnitOwner($customerItemNumberOwnerTransfer),
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER => $this->buildCustomerOwner($customerItemNumberOwnerTransfer),
        };
    }

    protected function buildCompanyOwner(CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer): CustomerItemNumberOwnerTransfer
    {
        $idCompany = $customerItemNumberOwnerTransfer->getIdCompany();
        $resultCustomerItemNumberOwnerTransfer = (new CustomerItemNumberOwnerTransfer())->setIdCompany($idCompany);

        if (!$idCompany) {
            return $resultCustomerItemNumberOwnerTransfer;
        }

        return $resultCustomerItemNumberOwnerTransfer->setOwnerKey(sprintf(static::OWNER_KEY_PATTERN_COMPANY, $idCompany));
    }

    protected function buildCompanyBusinessUnitOwner(CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer): CustomerItemNumberOwnerTransfer
    {
        $idCompany = $customerItemNumberOwnerTransfer->getIdCompany();
        $idCompanyBusinessUnit = $customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit();
        $resultCustomerItemNumberOwnerTransfer = (new CustomerItemNumberOwnerTransfer())
            ->setIdCompany($idCompany)
            ->setIdCompanyBusinessUnit($idCompanyBusinessUnit);

        if (!$idCompany || !$idCompanyBusinessUnit) {
            return $resultCustomerItemNumberOwnerTransfer;
        }

        return $resultCustomerItemNumberOwnerTransfer->setOwnerKey(sprintf(static::OWNER_KEY_PATTERN_COMPANY_BUSINESS_UNIT, $idCompanyBusinessUnit));
    }

    protected function buildCustomerOwner(CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer): CustomerItemNumberOwnerTransfer
    {
        $idCompany = $customerItemNumberOwnerTransfer->getIdCompany();
        $idCustomer = $customerItemNumberOwnerTransfer->getIdCustomer();
        $resultCustomerItemNumberOwnerTransfer = (new CustomerItemNumberOwnerTransfer())
            ->setIdCompany($idCompany)
            ->setIdCustomer($idCustomer);

        if (!$idCompany || !$idCustomer) {
            return $resultCustomerItemNumberOwnerTransfer;
        }

        return $resultCustomerItemNumberOwnerTransfer->setOwnerKey(sprintf(static::OWNER_KEY_PATTERN_CUSTOMER, $idCompany, $idCustomer));
    }
}
