<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander;

use ArrayObject;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

class PersistedCustomerItemNumberExpander implements PersistedCustomerItemNumberExpanderInterface
{
    public function __construct(protected CustomerItemNumberReaderInterface $customerItemNumberReader)
    {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function expand(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $persistedCustomerItemNumberTransfers = $this->customerItemNumberReader->getCustomerItemNumbersIndexedById(
            $this->extractCustomerItemNumberIds($customerItemNumberTransfers),
        );

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $persistedCustomerItemNumberTransfer = $persistedCustomerItemNumberTransfers[(int)$customerItemNumberTransfer->getIdCustomerItemNumber()] ?? null;

            if ($persistedCustomerItemNumberTransfer === null) {
                continue;
            }

            if ($customerItemNumberTransfer->getIsActive() === null) {
                $customerItemNumberTransfer->setIsActive($persistedCustomerItemNumberTransfer->getIsActive());
            }

            $customerItemNumberTransfer
                ->setOwnerKey($persistedCustomerItemNumberTransfer->getOwnerKey())
                ->setIdCompany($persistedCustomerItemNumberTransfer->getIdCompany())
                ->setIdCompanyBusinessUnit($persistedCustomerItemNumberTransfer->getIdCompanyBusinessUnit())
                ->setIdCustomer($persistedCustomerItemNumberTransfer->getIdCustomer())
                ->setIdProductConcrete($persistedCustomerItemNumberTransfer->getIdProductConcrete())
                ->setSku($persistedCustomerItemNumberTransfer->getSku())
                ->setCreatedAt($persistedCustomerItemNumberTransfer->getCreatedAt())
                ->setUpdatedAt($persistedCustomerItemNumberTransfer->getUpdatedAt());
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return list<int>
     */
    protected function extractCustomerItemNumberIds(ArrayObject $customerItemNumberTransfers): array
    {
        $customerItemNumberIds = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIdCustomerItemNumber() === null) {
                continue;
            }

            $customerItemNumberIds[] = $customerItemNumberTransfer->getIdCustomerItemNumber();
        }

        return array_values(array_unique($customerItemNumberIds));
    }
}
