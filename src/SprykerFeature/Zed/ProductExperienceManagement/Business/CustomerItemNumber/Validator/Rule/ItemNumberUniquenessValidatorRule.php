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

class ItemNumberUniquenessValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
    protected const string KEY_PATTERN = '%s|%s';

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
        $persistedCustomerItemNumberIdsIndexedByKey = $this->getPersistedCustomerItemNumberIdsIndexedByKey($customerItemNumberTransfers);
        $requestedKeys = [];

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            if (!$customerItemNumberTransfer->getIsActive()) {
                continue;
            }

            $key = $this->createKey($customerItemNumberTransfer);
            $idPersistedCustomerItemNumber = $persistedCustomerItemNumberIdsIndexedByKey[$key] ?? null;
            $isPersistedByAnotherCustomerItemNumber = $idPersistedCustomerItemNumber !== null
                && $idPersistedCustomerItemNumber !== $customerItemNumberTransfer->getIdCustomerItemNumber();

            if (!isset($requestedKeys[$key]) && !$isPersistedByAnotherCustomerItemNumber) {
                $requestedKeys[$key] = true;

                continue;
            }

            $errorCollectionTransfer->addError(
                $this->customerItemNumberErrorCreator->createError($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE),
            );
        }

        return $errorCollectionTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return array<string, int>
     */
    protected function getPersistedCustomerItemNumberIdsIndexedByKey(ArrayObject $customerItemNumberTransfers): array
    {
        $customerItemNumberConditionsTransfer = (new CustomerItemNumberConditionsTransfer())->setIsActive(true);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $customerItemNumberConditionsTransfer
                ->addOwnerKey($customerItemNumberTransfer->getOwnerKeyOrFail())
                ->addItemNumber($customerItemNumberTransfer->getItemNumberOrFail());
        }

        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions($customerItemNumberConditionsTransfer),
        );

        $persistedCustomerItemNumberIdsIndexedByKey = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $persistedCustomerItemNumberTransfer) {
            $persistedCustomerItemNumberIdsIndexedByKey[$this->createKey($persistedCustomerItemNumberTransfer)] = $persistedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail();
        }

        return $persistedCustomerItemNumberIdsIndexedByKey;
    }

    protected function createKey(CustomerItemNumberTransfer $customerItemNumberTransfer): string
    {
        return sprintf(static::KEY_PATTERN, $customerItemNumberTransfer->getOwnerKey(), mb_strtolower((string)$customerItemNumberTransfer->getItemNumber()));
    }
}
