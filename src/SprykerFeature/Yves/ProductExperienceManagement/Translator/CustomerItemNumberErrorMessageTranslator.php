<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Translator;

use ArrayObject;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Shared\Log\LoggerTrait;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberErrorMessageTranslator implements CustomerItemNumberErrorMessageTranslatorInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_GLOSSARY_KEY_NOT_FOUND = 'No glossary key for the customer item number error message "%s". The generic error is shown.';

    public const string GLOSSARY_KEY_ERROR_GENERIC = 'product_experience_management.customer_item_number.error.generic';

    /**
     * @var array<string, string>
     */
    public const array GLOSSARY_KEYS = [
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED => 'product_experience_management.customer_item_number.error.limit_exceeded',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE => 'product_experience_management.customer_item_number.error.item_number_duplicate',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_ALREADY_MAPPED => 'product_experience_management.customer_item_number.error.product_already_mapped',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED => 'product_experience_management.customer_item_number.error.item_number_required',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG => 'product_experience_management.customer_item_number.error.item_number_too_long',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_INVALID_CHARACTERS => 'product_experience_management.customer_item_number.error.item_number_invalid_characters',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_NOT_FOUND => 'product_experience_management.customer_item_number.error.product_not_found',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND => 'product_experience_management.customer_item_number.error.owner_not_found',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_LEVEL_NOT_SUPPORTED => 'product_experience_management.customer_item_number.error.owner_level_not_supported',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND => 'product_experience_management.customer_item_number.error.not_found',
        ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED => 'product_experience_management.customer_item_number.error.access_denied',
    ];

    public function __construct(
        protected readonly GlossaryStorageClientInterface $glossaryStorageClient,
        protected readonly LocaleClientInterface $localeClient,
    ) {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\ErrorTransfer> $errorTransfers
     *
     * @return list<string>
     */
    public function translateErrors(ArrayObject $errorTransfers): array
    {
        $localeName = $this->localeClient->getCurrentLocale();
        $errorMessages = [];

        foreach ($errorTransfers as $errorTransfer) {
            $errorMessages[] = $this->glossaryStorageClient->translate(
                $this->getGlossaryKey((string)$errorTransfer->getMessage()),
                $localeName,
                $errorTransfer->getParameters(),
            );
        }

        return $errorMessages;
    }

    protected function getGlossaryKey(string $errorMessage): string
    {
        if (isset(static::GLOSSARY_KEYS[$errorMessage])) {
            return static::GLOSSARY_KEYS[$errorMessage];
        }

        $this->getLogger()->warning(sprintf(static::LOG_MESSAGE_GLOSSARY_KEY_NOT_FOUND, $errorMessage));

        return static::GLOSSARY_KEY_ERROR_GENERIC;
    }
}
