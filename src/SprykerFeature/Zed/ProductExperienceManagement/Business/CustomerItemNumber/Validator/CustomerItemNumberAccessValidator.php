<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use Spryker\Zed\Kernel\PermissionAwareTrait;
use SprykerFeature\Shared\ProductExperienceManagement\Plugin\Permission\ManageCustomerItemNumbersPermissionPlugin;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;

class CustomerItemNumberAccessValidator implements CustomerItemNumberAccessValidatorInterface
{
    use PermissionAwareTrait;

    public function __construct(protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator)
    {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(
        ArrayObject $customerItemNumberTransfers,
        int $idCompanyUser,
        CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
        bool $isOwnershipChecked,
    ): ErrorCollectionTransfer {
        $ownerKey = $companyUserCustomerItemNumberOwnerTransfer->getOwnerKey();

        if ($ownerKey === null) {
            return $this->createErrorForEachItem($customerItemNumberTransfers, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND);
        }

        if (!$this->can(ManageCustomerItemNumbersPermissionPlugin::KEY, $idCompanyUser)) {
            return $this->createErrorForEachItem($customerItemNumberTransfers, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED);
        }

        if (!$isOwnershipChecked) {
            return new ErrorCollectionTransfer();
        }

        return $this->validateOwnership($customerItemNumberTransfers, $ownerKey);
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function validateOwnership(ArrayObject $customerItemNumberTransfers, string $ownerKey): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getOwnerKey() === $ownerKey) {
                continue;
            }

            $errorCollectionTransfer->addError(
                $this->customerItemNumberErrorCreator->createError($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND),
            );
        }

        return $errorCollectionTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function createErrorForEachItem(ArrayObject $customerItemNumberTransfers, string $message): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();

        foreach (array_keys($customerItemNumberTransfers->getArrayCopy()) as $index) {
            $errorCollectionTransfer->addError($this->customerItemNumberErrorCreator->createError($index, $message));
        }

        return $errorCollectionTransfer;
    }
}
