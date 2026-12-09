<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;

abstract class AbstractCachedImportOwnerResolver implements CustomerItemNumberImportOwnerResolverInterface
{
    protected const int CACHE_SIZE = 1000;

    /**
     * @var array<string, \Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer>
     */
    protected array $customerItemNumberOwnerCache = [];

    protected function findCachedOwner(string $cacheKey): ?CustomerItemNumberOwnerTransfer
    {
        if (!isset($this->customerItemNumberOwnerCache[$cacheKey])) {
            return null;
        }

        return clone $this->customerItemNumberOwnerCache[$cacheKey];
    }

    protected function cacheOwner(string $cacheKey, CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer): CustomerItemNumberOwnerTransfer
    {
        if (count($this->customerItemNumberOwnerCache) >= static::CACHE_SIZE) {
            $this->customerItemNumberOwnerCache = [];
        }

        $this->customerItemNumberOwnerCache[$cacheKey] = clone $customerItemNumberOwnerTransfer;

        return $customerItemNumberOwnerTransfer;
    }
}
