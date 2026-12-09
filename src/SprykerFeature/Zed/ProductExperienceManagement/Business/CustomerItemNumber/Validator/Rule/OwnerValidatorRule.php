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

class OwnerValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
    public function __construct(protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator)
    {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(ArrayObject $customerItemNumberTransfers): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getOwnerKey() !== null) {
                continue;
            }

            $errorCollectionTransfer->addError(
                $this->customerItemNumberErrorCreator->createError($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND),
            );
        }

        return $errorCollectionTransfer;
    }
}
