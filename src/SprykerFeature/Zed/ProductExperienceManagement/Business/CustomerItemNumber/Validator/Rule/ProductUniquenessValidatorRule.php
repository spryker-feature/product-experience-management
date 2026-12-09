<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

class ProductUniquenessValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
    protected const string KEY_PATTERN = '%s|%d';

    public function __construct(
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
        protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator,
    ) {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(ArrayObject $customerItemNumberTransfers): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();
        $usedKeys = $this->getPersistedKeys($customerItemNumberTransfers);

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $key = $this->createKey($customerItemNumberTransfer);

            if (!isset($usedKeys[$key])) {
                $usedKeys[$key] = true;

                continue;
            }

            $errorCollectionTransfer->addError(
                $this->customerItemNumberErrorCreator->createError($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_ALREADY_MAPPED),
            );
        }

        return $errorCollectionTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return array<string, bool>
     */
    protected function getPersistedKeys(ArrayObject $customerItemNumberTransfers): array
    {
        $customerItemNumberConditionsTransfer = (new CustomerItemNumberConditionsTransfer())->setIsActive(true);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $customerItemNumberConditionsTransfer
                ->addOwnerKey($customerItemNumberTransfer->getOwnerKeyOrFail())
                ->addIdProductConcrete($customerItemNumberTransfer->getIdProductConcreteOrFail());
        }

        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions($customerItemNumberConditionsTransfer),
        );

        $persistedKeys = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $persistedCustomerItemNumberTransfer) {
            $persistedKeys[$this->createKey($persistedCustomerItemNumberTransfer)] = true;
        }

        return $persistedKeys;
    }

    protected function createKey(CustomerItemNumberTransfer $customerItemNumberTransfer): string
    {
        return sprintf(static::KEY_PATTERN, $customerItemNumberTransfer->getOwnerKey(), $customerItemNumberTransfer->getIdProductConcrete());
    }
}
