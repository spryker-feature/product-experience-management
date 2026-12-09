<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\Translator\Business\TranslatorFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberReplacementHintReader implements CustomerItemNumberReplacementHintReaderInterface
{
    protected const string MESSAGE_PRODUCT_ALREADY_USES = '%owner% already uses %replacedItemNumber% for this product.';

    protected const string MESSAGE_PRODUCT_ALREADY_USES_AND_SAVING_CHANGES_IT
        = '%owner% already uses %replacedItemNumber% for this product. Saving changes it to %itemNumber%.';

    protected const string PARAMETER_OWNER = '%owner%';

    protected const string PARAMETER_REPLACED_ITEM_NUMBER = '%replacedItemNumber%';

    protected const string PARAMETER_ITEM_NUMBER = '%itemNumber%';

    protected const array EMPHASISED_PARAMETERS = [
        self::PARAMETER_REPLACED_ITEM_NUMBER,
        self::PARAMETER_ITEM_NUMBER,
    ];

    protected const string PATTERN_PARAMETERS = '/(%owner%|%replacedItemNumber%|%itemNumber%)/';

    protected const string SEPARATOR_OWNER = ' / ';

    public function __construct(
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
        protected CustomerItemNumberOwnerReaderInterface $customerItemNumberOwnerReader,
        protected TranslatorFacadeInterface $translatorFacade,
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
    ) {
    }

    /**
     * @return list<array{text: string, isEmphasised: bool}>
     */
    public function findHintSegments(CustomerItemNumberTransfer $customerItemNumberTransfer): array
    {
        if (!$this->hasOwnerOfConfiguredLevel($customerItemNumberTransfer)) {
            return [];
        }

        $replacedCustomerItemNumberTransfer = $this->customerItemNumberReader->findOwnerCustomerItemNumberOfProduct(
            $customerItemNumberTransfer,
        );

        if ($replacedCustomerItemNumberTransfer === null) {
            return [];
        }

        $ownerName = $this->findOwnerName($customerItemNumberTransfer);

        if ($ownerName === null) {
            return [];
        }

        $replacedItemNumber = (string)$replacedCustomerItemNumberTransfer->getItemNumber();
        $itemNumber = trim((string)$customerItemNumberTransfer->getItemNumber());

        // An empty field has no save to describe, and the stored number describes a save that changes nothing.
        if ($itemNumber === '' || $itemNumber === $replacedItemNumber) {
            return $this->createSegments(static::MESSAGE_PRODUCT_ALREADY_USES, [
                static::PARAMETER_OWNER => $ownerName,
                static::PARAMETER_REPLACED_ITEM_NUMBER => $replacedItemNumber,
            ]);
        }

        return $this->createSegments(static::MESSAGE_PRODUCT_ALREADY_USES_AND_SAVING_CHANGES_IT, [
            static::PARAMETER_OWNER => $ownerName,
            static::PARAMETER_REPLACED_ITEM_NUMBER => $replacedItemNumber,
            static::PARAMETER_ITEM_NUMBER => $itemNumber,
        ]);
    }

    /**
     * @param array<string, string> $valuesByParameter
     *
     * @return list<array{text: string, isEmphasised: bool}>
     */
    protected function createSegments(string $message, array $valuesByParameter): array
    {
        $translatedMessage = $this->translatorFacade->trans($message);
        $parts = preg_split(
            static::PATTERN_PARAMETERS,
            $translatedMessage,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        );

        if ($parts === false) {
            $parts = [$translatedMessage];
        }

        $segments = [];

        foreach ($parts as $part) {
            $segments[] = [
                CustomerItemNumberReplacementHintReaderInterface::KEY_TEXT => $valuesByParameter[$part] ?? $part,
                CustomerItemNumberReplacementHintReaderInterface::KEY_IS_EMPHASISED => in_array($part, static::EMPHASISED_PARAMETERS, true),
            ];
        }

        return $segments;
    }

    protected function hasOwnerOfConfiguredLevel(CustomerItemNumberTransfer $customerItemNumberTransfer): bool
    {
        if ($customerItemNumberTransfer->getIdCompany() === null) {
            return false;
        }

        $ownerLevel = $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel();

        if ($ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            return $customerItemNumberTransfer->getIdCompanyBusinessUnit() !== null;
        }

        if ($ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER) {
            return $customerItemNumberTransfer->getIdCustomer() !== null;
        }

        return $ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY;
    }

    protected function findOwnerName(CustomerItemNumberTransfer $customerItemNumberTransfer): ?string
    {
        $ownerNames = array_filter([
            $this->customerItemNumberOwnerReader->findCompanyName($customerItemNumberTransfer->getIdCompany()),
            $this->customerItemNumberOwnerReader->findBusinessUnitName($customerItemNumberTransfer->getIdCompanyBusinessUnit()),
            $this->customerItemNumberOwnerReader->findCustomerName($customerItemNumberTransfer->getIdCustomer()),
        ]);

        if ($ownerNames === []) {
            return null;
        }

        return implode(static::SEPARATOR_OWNER, $ownerNames);
    }
}
