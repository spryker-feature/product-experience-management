<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;

class CustomerItemNumberNormalizer implements CustomerItemNumberNormalizerInterface
{
    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function normalizeForCreate(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $normalizedCustomerItemNumberTransfers = [];

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $normalizedCustomerItemNumberTransfer = (new CustomerItemNumberTransfer())
                ->setOwnerKey($customerItemNumberTransfer->getOwnerKey())
                ->setIdCompany($customerItemNumberTransfer->getIdCompany())
                ->setIdCompanyBusinessUnit($customerItemNumberTransfer->getIdCompanyBusinessUnit())
                ->setIdCustomer($customerItemNumberTransfer->getIdCustomer())
                ->setIdProductConcrete($customerItemNumberTransfer->getIdProductConcrete())
                ->setSku($customerItemNumberTransfer->getSku())
                ->setItemNumber($this->trimItemNumber($customerItemNumberTransfer->getItemNumber()));

            $normalizedCustomerItemNumberTransfer = $this->copyChangeTracking($customerItemNumberTransfer, $normalizedCustomerItemNumberTransfer);

            if ($normalizedCustomerItemNumberTransfer->getIsActive() === null) {
                $normalizedCustomerItemNumberTransfer->setIsActive(true);
            }

            $normalizedCustomerItemNumberTransfers[$index] = $normalizedCustomerItemNumberTransfer;
        }

        return new ArrayObject($normalizedCustomerItemNumberTransfers);
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function normalizeForUpdate(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $normalizedCustomerItemNumberTransfers = [];

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $normalizedCustomerItemNumberTransfer = (new CustomerItemNumberTransfer())
                ->setIdCustomerItemNumber($customerItemNumberTransfer->getIdCustomerItemNumber())
                ->setItemNumber($this->trimItemNumber($customerItemNumberTransfer->getItemNumber()));

            $normalizedCustomerItemNumberTransfers[$index] = $this->copyChangeTracking($customerItemNumberTransfer, $normalizedCustomerItemNumberTransfer);
        }

        return new ArrayObject($normalizedCustomerItemNumberTransfers);
    }

    /**
     * @param array<int> $customerItemNumberIds
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function normalizeForDelete(array $customerItemNumberIds): ArrayObject
    {
        $normalizedCustomerItemNumberTransfers = [];

        foreach ($customerItemNumberIds as $index => $idCustomerItemNumber) {
            $normalizedCustomerItemNumberTransfers[$index] = (new CustomerItemNumberTransfer())->setIdCustomerItemNumber($idCustomerItemNumber);
        }

        return new ArrayObject($normalizedCustomerItemNumberTransfers);
    }

    protected function copyChangeTracking(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        CustomerItemNumberTransfer $normalizedCustomerItemNumberTransfer,
    ): CustomerItemNumberTransfer {
        if ($customerItemNumberTransfer->getSource() !== null) {
            $normalizedCustomerItemNumberTransfer->setSource($customerItemNumberTransfer->getSource());
        }

        if ($customerItemNumberTransfer->getIsActive() !== null) {
            $normalizedCustomerItemNumberTransfer->setIsActive($customerItemNumberTransfer->getIsActive());
        }

        if ($customerItemNumberTransfer->getUpdatedBy() !== null) {
            $normalizedCustomerItemNumberTransfer->setUpdatedBy($customerItemNumberTransfer->getUpdatedBy());
        }

        return $normalizedCustomerItemNumberTransfer;
    }

    protected function trimItemNumber(?string $itemNumber): ?string
    {
        if ($itemNumber === null) {
            return null;
        }

        return trim($itemNumber);
    }
}
