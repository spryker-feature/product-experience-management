<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher;

use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;

class CustomerItemNumberOwnerFlagWriter implements CustomerItemNumberOwnerFlagWriterInterface
{
    public function __construct(
        protected readonly ProductExperienceManagementRepositoryInterface $repository,
        protected readonly ProductExperienceManagementEntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<string> $ownerKeys
     */
    public function refreshOwnerFlags(array $ownerKeys): void
    {
        $ownerKeys = array_values(array_unique($ownerKeys));

        if ($ownerKeys === []) {
            return;
        }

        $ownerKeysWithCustomerItemNumbers = array_keys(array_filter(
            $this->repository->countCustomerItemNumbersGroupedByOwnerKey($ownerKeys),
            static fn (int $count): bool => $count > 0,
        ));
        $ownerKeysWithFlag = $this->repository->getOwnerKeysWithCustomerItemNumberStorage($ownerKeys);

        $this->entityManager->createCustomerItemNumberStorages(
            array_values(array_diff($ownerKeysWithCustomerItemNumbers, $ownerKeysWithFlag)),
        );
        $this->entityManager->deleteCustomerItemNumberStoragesByOwnerKeys(
            array_values(array_diff($ownerKeysWithFlag, $ownerKeysWithCustomerItemNumbers)),
        );
    }
}
