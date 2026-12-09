<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\KeyGenerator;

use Generated\Shared\Transfer\SynchronizationDataTransfer;
use Spryker\Service\Synchronization\SynchronizationServiceInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Builds the keys with the key builder that the synchronization behavior uses for the same resource.
 */
class CustomerItemNumberKeyGenerator implements CustomerItemNumberKeyGeneratorInterface
{
    public function __construct(protected readonly SynchronizationServiceInterface $synchronizationService)
    {
    }

    public function generateOwnerFlagKey(string $ownerKey): string
    {
        return $this->generateKey($ownerKey);
    }

    public function generateSearchDocumentId(string $ownerKey, int $idProductConcrete): string
    {
        return $this->generateKey(sprintf(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_KEY_SUFFIX_PATTERN, $ownerKey, $idProductConcrete));
    }

    protected function generateKey(string $keySuffix): string
    {
        return $this->synchronizationService
            ->getStorageKeyBuilder(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_RESOURCE_NAME)
            ->generateKey((new SynchronizationDataTransfer())->setReference($keySuffix));
    }
}
