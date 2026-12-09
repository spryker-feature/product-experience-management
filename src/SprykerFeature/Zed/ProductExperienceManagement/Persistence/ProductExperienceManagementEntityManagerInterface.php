<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ProductAttributeStorageTransfer;

interface ProductExperienceManagementEntityManagerInterface
{
    public function saveProductAttributeStorage(
        int $idProductManagementAttribute,
        string $attributeKey,
        ProductAttributeStorageTransfer $productAttributeStorageTransfer,
    ): void;

    public function createCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberTransfer;

    public function updateCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): ?CustomerItemNumberTransfer;

    /**
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberSearchTransfer> $customerItemNumberSearchTransfers
     */
    public function saveCustomerItemNumberSearchCollection(array $customerItemNumberSearchTransfers): void;

    /**
     * @param list<int> $customerItemNumberIds
     */
    public function deleteCustomerItemNumberSearchesByCustomerItemNumberIds(array $customerItemNumberIds): void;

    /**
     * @param list<string> $ownerKeys
     */
    public function createCustomerItemNumberStorages(array $ownerKeys): void;

    /**
     * @param list<string> $ownerKeys
     */
    public function deleteCustomerItemNumberStoragesByOwnerKeys(array $ownerKeys): void;
}
