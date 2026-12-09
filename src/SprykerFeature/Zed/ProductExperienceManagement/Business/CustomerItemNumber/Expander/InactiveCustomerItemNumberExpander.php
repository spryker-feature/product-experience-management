<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

class InactiveCustomerItemNumberExpander implements InactiveCustomerItemNumberExpanderInterface
{
    protected const string KEY_PATTERN = '%s|%d';

    public function __construct(protected CustomerItemNumberReaderInterface $customerItemNumberReader)
    {
    }

    public function expand(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $inactiveCustomerItemNumberIdsIndexedByKey = $this->getInactiveCustomerItemNumberIdsIndexedByKey($customerItemNumberTransfers);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getOwnerKey() === null || $customerItemNumberTransfer->getIdProductConcrete() === null) {
                continue;
            }

            $idInactiveCustomerItemNumber = $inactiveCustomerItemNumberIdsIndexedByKey[$this->createKey($customerItemNumberTransfer)] ?? null;

            if ($idInactiveCustomerItemNumber !== null) {
                $customerItemNumberTransfer->setIdCustomerItemNumber($idInactiveCustomerItemNumber);
            }
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return array<string, int>
     */
    protected function getInactiveCustomerItemNumberIdsIndexedByKey(ArrayObject $customerItemNumberTransfers): array
    {
        $customerItemNumberConditionsTransfer = (new CustomerItemNumberConditionsTransfer())->setIsActive(false);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getOwnerKey() === null || $customerItemNumberTransfer->getIdProductConcrete() === null) {
                continue;
            }

            $customerItemNumberConditionsTransfer
                ->addOwnerKey($customerItemNumberTransfer->getOwnerKey())
                ->addIdProductConcrete($customerItemNumberTransfer->getIdProductConcrete());
        }

        if ($customerItemNumberConditionsTransfer->getOwnerKeys() === []) {
            return [];
        }

        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions($customerItemNumberConditionsTransfer),
        );

        $inactiveCustomerItemNumberIdsIndexedByKey = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $inactiveCustomerItemNumberTransfer) {
            $inactiveCustomerItemNumberIdsIndexedByKey[$this->createKey($inactiveCustomerItemNumberTransfer)] = $inactiveCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail();
        }

        return $inactiveCustomerItemNumberIdsIndexedByKey;
    }

    protected function createKey(CustomerItemNumberTransfer $customerItemNumberTransfer): string
    {
        return sprintf(static::KEY_PATTERN, $customerItemNumberTransfer->getOwnerKey(), $customerItemNumberTransfer->getIdProductConcrete());
    }
}
