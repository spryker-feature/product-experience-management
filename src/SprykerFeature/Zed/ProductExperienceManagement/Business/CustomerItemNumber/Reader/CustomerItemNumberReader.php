<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader;

use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Spryker\Shared\Log\LoggerTrait;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CompanyUserCustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberReader implements CustomerItemNumberReaderInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_OWNER_LEVEL_NOT_SUPPORTED = 'The customer item number owner level "%s" is not supported.';

    public function __construct(
        protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository,
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected CompanyUserCustomerItemNumberOwnerResolverInterface $companyUserCustomerItemNumberOwnerResolver,
    ) {
    }

    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
    ): CustomerItemNumberCollectionTransfer {
        $ownerLevel = $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel();

        if (!in_array($ownerLevel, SharedProductExperienceManagementConfig::SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS, true)) {
            $this->getLogger()->error(sprintf(static::LOG_MESSAGE_OWNER_LEVEL_NOT_SUPPORTED, $ownerLevel));

            return new CustomerItemNumberCollectionTransfer();
        }

        $idCompanyUser = $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditions()?->getIdCompanyUser();

        if ($idCompanyUser === null) {
            return $this->productExperienceManagementRepository->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer, $ownerLevel);
        }

        return $this->getCompanyUserCustomerItemNumberCollection($customerItemNumberCriteriaTransfer, $ownerLevel, $idCompanyUser);
    }

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return array<int, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function getCustomerItemNumbersIndexedById(array $customerItemNumberIds): array
    {
        if ($customerItemNumberIds === []) {
            return [];
        }

        $customerItemNumberCriteriaTransfer = (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
            (new CustomerItemNumberConditionsTransfer())->setCustomerItemNumberIds($customerItemNumberIds),
        );

        $customerItemNumbersIndexedById = [];

        foreach ($this->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer)->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $customerItemNumbersIndexedById[$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()] = $customerItemNumberTransfer;
        }

        return $customerItemNumbersIndexedById;
    }

    protected function getCompanyUserCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
        string $ownerLevel,
        int $idCompanyUser,
    ): CustomerItemNumberCollectionTransfer {
        $ownerKey = $this->companyUserCustomerItemNumberOwnerResolver->resolveOwner($idCompanyUser)->getOwnerKey();
        $customerItemNumberConditionsTransfer = $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditionsOrFail();
        $requestedOwnerKeys = $customerItemNumberConditionsTransfer->getOwnerKeys();

        if ($ownerKey === null || ($requestedOwnerKeys !== [] && !in_array($ownerKey, $requestedOwnerKeys, true))) {
            return new CustomerItemNumberCollectionTransfer();
        }

        $companyUserCustomerItemNumberCriteriaTransfer = (new CustomerItemNumberCriteriaTransfer())
            ->fromArray($customerItemNumberCriteriaTransfer->toArray(), true)
            ->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->fromArray($customerItemNumberConditionsTransfer->toArray(), true)
                    ->setOwnerKeys([$ownerKey]),
            );

        return $this->productExperienceManagementRepository->getCustomerItemNumberCollection($companyUserCustomerItemNumberCriteriaTransfer, $ownerLevel);
    }
}
