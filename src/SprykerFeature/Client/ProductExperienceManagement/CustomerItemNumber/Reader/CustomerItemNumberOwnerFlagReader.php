<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader;

use Spryker\Client\Storage\StorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\KeyGenerator\CustomerItemNumberKeyGeneratorInterface;

class CustomerItemNumberOwnerFlagReader implements CustomerItemNumberOwnerFlagReaderInterface
{
    public function __construct(
        protected readonly StorageClientInterface $storageClient,
        protected readonly CustomerItemNumberKeyGeneratorInterface $customerItemNumberKeyGenerator,
    ) {
    }

    public function hasOwnerFlag(string $ownerKey): bool
    {
        return $this->storageClient->get($this->customerItemNumberKeyGenerator->generateOwnerFlagKey($ownerKey)) !== null;
    }
}
