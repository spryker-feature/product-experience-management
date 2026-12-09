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
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

class CustomerItemNumberExistenceValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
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
        $customerItemNumberIds = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $customerItemNumberIds[] = (int)$customerItemNumberTransfer->getIdCustomerItemNumber();
        }

        $persistedCustomerItemNumberTransfers = $this->customerItemNumberReader->getCustomerItemNumbersIndexedById(
            array_values(array_unique(array_filter($customerItemNumberIds))),
        );

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            if (isset($persistedCustomerItemNumberTransfers[(int)$customerItemNumberTransfer->getIdCustomerItemNumber()])) {
                continue;
            }

            $errorCollectionTransfer->addError(
                $this->customerItemNumberErrorCreator->createError($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND),
            );
        }

        return $errorCollectionTransfer;
    }
}
