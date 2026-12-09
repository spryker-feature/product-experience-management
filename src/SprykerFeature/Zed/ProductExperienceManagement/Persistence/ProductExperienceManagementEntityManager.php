<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ProductAttributeStorageTransfer;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumber;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberSearch;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberStorage;
use Spryker\Zed\Kernel\Persistence\AbstractEntityManager;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementPersistenceFactory getFactory()
 */
class ProductExperienceManagementEntityManager extends AbstractEntityManager implements ProductExperienceManagementEntityManagerInterface
{
    public function saveProductAttributeStorage(
        int $idProductManagementAttribute,
        string $attributeKey,
        ProductAttributeStorageTransfer $productAttributeStorageTransfer,
    ): void {
        $productAttributeStorageEntity = $this->getFactory()
            ->createProductAttributeStorageQuery()
            ->filterByFkProductManagementAttribute($idProductManagementAttribute)
            ->findOneOrCreate();

        $productAttributeStorageEntity
            ->setAttributeKey($attributeKey)
            ->setData($productAttributeStorageTransfer->toArray())
            ->save();
    }

    public function createCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberTransfer
    {
        $customerItemNumberMapper = $this->getFactory()->createCustomerItemNumberMapper();
        $customerItemNumberEntity = $customerItemNumberMapper->mapCustomerItemNumberTransferToCustomerItemNumberEntity(
            $customerItemNumberTransfer,
            new SpyCustomerItemNumber(),
        );

        $customerItemNumberEntity->save();

        return $customerItemNumberMapper->mapCustomerItemNumberEntityToPersistedCustomerItemNumberTransfer($customerItemNumberEntity, $customerItemNumberTransfer);
    }

    public function updateCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): ?CustomerItemNumberTransfer
    {
        $customerItemNumberEntity = $this->getFactory()
            ->createCustomerItemNumberQuery()
            ->filterByIdCustomerItemNumber($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
            ->findOne();

        if ($customerItemNumberEntity === null) {
            return null;
        }

        $customerItemNumberEntity
            ->setItemNumber($customerItemNumberTransfer->getItemNumberOrFail())
            ->setSource($customerItemNumberTransfer->getSourceOrFail())
            ->setUpdatedBy($customerItemNumberTransfer->getUpdatedBy());

        if ($customerItemNumberTransfer->getIsActive() !== null) {
            $customerItemNumberEntity->setIsActive($customerItemNumberTransfer->getIsActive());
        }

        $customerItemNumberEntity->save();

        return $this->getFactory()->createCustomerItemNumberMapper()->mapCustomerItemNumberEntityToPersistedCustomerItemNumberTransfer($customerItemNumberEntity, $customerItemNumberTransfer);
    }

    /**
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberSearchTransfer> $customerItemNumberSearchTransfers
     */
    public function saveCustomerItemNumberSearchCollection(array $customerItemNumberSearchTransfers): void
    {
        if ($customerItemNumberSearchTransfers === []) {
            return;
        }

        $customerItemNumberIds = [];
        $keys = [];

        foreach ($customerItemNumberSearchTransfers as $customerItemNumberSearchTransfer) {
            $customerItemNumberIds[] = $customerItemNumberSearchTransfer->getIdCustomerItemNumberOrFail();
            $keys[] = $customerItemNumberSearchTransfer->getKeyOrFail();
        }

        $customerItemNumberSearchEntitiesById = [];
        $customerItemNumberSearchEntitiesByKey = [];
        $customerItemNumberSearchEntities = $this->getFactory()
            ->createCustomerItemNumberSearchQuery()
            ->filterByFkCustomerItemNumber_In($customerItemNumberIds)
            ->_or()
            ->filterByKey_In($keys)
            ->find();

        foreach ($customerItemNumberSearchEntities as $customerItemNumberSearchEntity) {
            $customerItemNumberSearchEntitiesById[$customerItemNumberSearchEntity->getFkCustomerItemNumber()] = $customerItemNumberSearchEntity;
            $customerItemNumberSearchEntitiesByKey[(string)$customerItemNumberSearchEntity->getKey()] = $customerItemNumberSearchEntity;
        }

        foreach ($customerItemNumberSearchTransfers as $customerItemNumberSearchTransfer) {
            $idCustomerItemNumber = $customerItemNumberSearchTransfer->getIdCustomerItemNumberOrFail();
            $customerItemNumberSearchEntity = $customerItemNumberSearchEntitiesById[$idCustomerItemNumber]
                ?? $customerItemNumberSearchEntitiesByKey[$customerItemNumberSearchTransfer->getKeyOrFail()]
                ?? new SpyCustomerItemNumberSearch();

            $customerItemNumberSearchEntity
                ->setFkCustomerItemNumber($idCustomerItemNumber)
                ->setKeySuffix($customerItemNumberSearchTransfer->getKeySuffixOrFail())
                ->setData($customerItemNumberSearchTransfer->getData())
                ->save();
        }
    }

    /**
     * @param list<int> $customerItemNumberIds
     */
    public function deleteCustomerItemNumberSearchesByCustomerItemNumberIds(array $customerItemNumberIds): void
    {
        if ($customerItemNumberIds === []) {
            return;
        }

        $customerItemNumberSearchEntities = $this->getFactory()
            ->createCustomerItemNumberSearchQuery()
            ->filterByFkCustomerItemNumber_In($customerItemNumberIds)
            ->find();

        foreach ($customerItemNumberSearchEntities as $customerItemNumberSearchEntity) {
            $customerItemNumberSearchEntity->delete();
        }
    }

    /**
     * @param list<string> $ownerKeys
     */
    public function createCustomerItemNumberStorages(array $ownerKeys): void
    {
        foreach ($ownerKeys as $ownerKey) {
            (new SpyCustomerItemNumberStorage())
                ->setOwnerKey($ownerKey)
                ->setData([])
                ->save();
        }
    }

    /**
     * @param list<string> $ownerKeys
     */
    public function deleteCustomerItemNumberStoragesByOwnerKeys(array $ownerKeys): void
    {
        if ($ownerKeys === []) {
            return;
        }

        $customerItemNumberStorageEntities = $this->getFactory()
            ->createCustomerItemNumberStorageQuery()
            ->filterByOwnerKey_In($ownerKeys)
            ->find();

        foreach ($customerItemNumberStorageEntities as $customerItemNumberStorageEntity) {
            $customerItemNumberStorageEntity->delete();
        }
    }
}
