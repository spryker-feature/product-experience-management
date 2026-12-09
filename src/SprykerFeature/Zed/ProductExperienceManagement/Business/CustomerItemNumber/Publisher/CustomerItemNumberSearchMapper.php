<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher;

use Generated\Shared\Transfer\CustomerItemNumberSearchTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\SynchronizationDataTransfer;
use Spryker\Service\Synchronization\SynchronizationServiceInterface;
use SprykerFeature\Shared\ProductExperienceManagement\CustomerItemNumber\CustomerItemNumberSearchTextCompactor;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

class CustomerItemNumberSearchMapper implements CustomerItemNumberSearchMapperInterface
{
    public function __construct(protected readonly SynchronizationServiceInterface $synchronizationService)
    {
    }

    public function mapCustomerItemNumberTransferToCustomerItemNumberSearchTransfer(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        CustomerItemNumberSearchTransfer $customerItemNumberSearchTransfer,
    ): CustomerItemNumberSearchTransfer {
        $ownerKey = $customerItemNumberTransfer->getOwnerKeyOrFail();
        $idProductConcrete = $customerItemNumberTransfer->getIdProductConcreteOrFail();
        $keySuffix = sprintf(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_KEY_SUFFIX_PATTERN, $ownerKey, $idProductConcrete);

        return $customerItemNumberSearchTransfer
            ->setIdCustomerItemNumber($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
            ->setOwnerKey($ownerKey)
            ->setKeySuffix($keySuffix)
            ->setKey($this->generateKey($keySuffix))
            ->setData([
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER => $ownerKey
                    . SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR
                    . $customerItemNumberTransfer->getItemNumberOrFail(),
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER_COMPACT => $ownerKey
                    . SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR
                    . CustomerItemNumberSearchTextCompactor::compact($customerItemNumberTransfer->getItemNumberOrFail()),
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE => $idProductConcrete,
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => $customerItemNumberTransfer->getIdProductAbstractOrFail(),
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU => $customerItemNumberTransfer->getSkuOrFail(),
            ]);
    }

    /**
     * @param array<string, mixed> $searchData
     */
    public function findOwnerKeyInSearchData(array $searchData): ?string
    {
        $ownerNumber = $searchData[SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER] ?? null;

        if (!is_string($ownerNumber) || !str_contains($ownerNumber, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR)) {
            return null;
        }

        return explode(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR, $ownerNumber, 2)[0];
    }

    protected function generateKey(string $keySuffix): string
    {
        return $this->synchronizationService
            ->getStorageKeyBuilder(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_RESOURCE_NAME)
            ->generateKey((new SynchronizationDataTransfer())->setReference($keySuffix));
    }
}
