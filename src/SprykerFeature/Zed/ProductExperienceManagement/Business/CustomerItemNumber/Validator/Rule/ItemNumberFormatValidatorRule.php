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

class ItemNumberFormatValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
    protected const string CONTROL_CHARACTERS_PATTERN = '/\p{Cc}/u';

    /**
     * Characters outside the Basic Multilingual Plane need 4 bytes in UTF-8, which a MariaDB/MySQL `utf8` (utf8mb3) column cannot store.
     */
    protected const string SUPPLEMENTARY_CHARACTERS_PATTERN = '/[\x{10000}-\x{10FFFF}]/u';

    /**
     * Control characters are rejected before this pattern.
     */
    protected const string ALLOWED_CHARACTERS_PATTERN = '/^[\p{L}\p{N} \-_.\/#+:()]+$/u';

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
            $errorMessage = $this->findErrorMessage((string)$customerItemNumberTransfer->getItemNumber());

            if ($errorMessage === null) {
                continue;
            }

            $errorCollectionTransfer->addError($this->customerItemNumberErrorCreator->createError(
                $index,
                $errorMessage,
                $errorMessage === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG ? [SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_MAX => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH] : [],
            ));
        }

        return $errorCollectionTransfer;
    }

    protected function findErrorMessage(string $itemNumber): ?string
    {
        if ($itemNumber === '') {
            return SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED;
        }

        if (
            !mb_check_encoding($itemNumber, 'UTF-8')
            || preg_match(static::CONTROL_CHARACTERS_PATTERN, $itemNumber) !== 0
            || preg_match(static::SUPPLEMENTARY_CHARACTERS_PATTERN, $itemNumber) !== 0
        ) {
            return SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_INVALID_CHARACTERS;
        }

        if (mb_strlen($itemNumber) > SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH) {
            return SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG;
        }

        if (preg_match(static::ALLOWED_CHARACTERS_PATTERN, $itemNumber) !== 1) {
            return SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_INVALID_CHARACTERS;
        }

        return null;
    }
}
