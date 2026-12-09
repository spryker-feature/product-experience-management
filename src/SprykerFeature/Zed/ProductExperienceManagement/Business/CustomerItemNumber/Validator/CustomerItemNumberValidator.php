<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator;

use ArrayObject;
use Generated\Shared\Transfer\ErrorCollectionTransfer;

class CustomerItemNumberValidator implements CustomerItemNumberValidatorInterface
{
    /**
     * @param list<\SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\CustomerItemNumberValidatorRuleInterface> $customerItemNumberValidatorRules
     */
    public function __construct(protected array $customerItemNumberValidatorRules)
    {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(
        ArrayObject $customerItemNumberTransfers,
        ?ErrorCollectionTransfer $initialErrorCollectionTransfer = null,
    ): ErrorCollectionTransfer {
        $errorCollectionTransfer = new ErrorCollectionTransfer();
        $validCustomerItemNumberTransfers = $customerItemNumberTransfers->getArrayCopy();

        foreach ($initialErrorCollectionTransfer?->getErrors() ?? [] as $errorTransfer) {
            $errorCollectionTransfer->addError($errorTransfer);
            unset($validCustomerItemNumberTransfers[$errorTransfer->getEntityIdentifierOrFail()]);
        }

        foreach ($this->customerItemNumberValidatorRules as $customerItemNumberValidatorRule) {
            if ($validCustomerItemNumberTransfers === []) {
                break;
            }

            $ruleErrorCollectionTransfer = $customerItemNumberValidatorRule->validate(new ArrayObject($validCustomerItemNumberTransfers));

            foreach ($ruleErrorCollectionTransfer->getErrors() as $errorTransfer) {
                $errorCollectionTransfer->addError($errorTransfer);
                unset($validCustomerItemNumberTransfers[$errorTransfer->getEntityIdentifierOrFail()]);
            }
        }

        return $errorCollectionTransfer;
    }
}
