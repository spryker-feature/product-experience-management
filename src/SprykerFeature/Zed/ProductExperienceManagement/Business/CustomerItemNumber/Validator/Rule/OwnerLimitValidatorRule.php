<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule;

use ArrayObject;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class OwnerLimitValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
    public function __construct(
        protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository,
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator,
    ) {
    }

    /**
     * The limit caps the ACTIVE numbers of an owner: the count it is compared against comes from
     * `countCustomerItemNumbersGroupedByOwnerKey()`, which counts only active rows. An item that ends up
     * inactive therefore takes no slot, and checking it against the limit would reject a change that adds
     * nothing to the count — renaming an owner's inactive number while the owner is at the limit, for one.
     * An inactive row that this item turns active does take a slot, and is checked like any other.
     *
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(ArrayObject $customerItemNumberTransfers): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();
        $limit = $this->productExperienceManagementConfig->getCustomerItemNumberLimitPerOwner();
        $countsIndexedByOwnerKey = $this->productExperienceManagementRepository->countCustomerItemNumbersGroupedByOwnerKey(
            $this->extractOwnerKeys($customerItemNumberTransfers),
        );

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIsActive() !== true) {
                continue;
            }

            $ownerKey = $customerItemNumberTransfer->getOwnerKeyOrFail();
            $count = $countsIndexedByOwnerKey[$ownerKey] ?? 0;

            if ($count < $limit) {
                $countsIndexedByOwnerKey[$ownerKey] = $count + 1;

                continue;
            }

            $errorCollectionTransfer->addError($this->customerItemNumberErrorCreator->createError(
                $index,
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED,
                [SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_LIMIT => $limit],
            ));
        }

        return $errorCollectionTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return list<string>
     */
    protected function extractOwnerKeys(ArrayObject $customerItemNumberTransfers): array
    {
        $ownerKeys = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $ownerKeys[] = $customerItemNumberTransfer->getOwnerKeyOrFail();
        }

        return array_values(array_unique($ownerKeys));
    }
}
