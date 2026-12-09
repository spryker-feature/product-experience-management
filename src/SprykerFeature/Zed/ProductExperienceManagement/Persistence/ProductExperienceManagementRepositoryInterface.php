<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence;

use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\FilterTransfer;

interface ProductExperienceManagementRepositoryInterface
{
    /**
     * @param array<int> $productManagementAttributeIds
     *
     * @return array<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getSynchronizationDataTransfers(
        array $productManagementAttributeIds,
        ?FilterTransfer $filterTransfer = null,
    ): array;

    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
        string $ownerLevel,
    ): CustomerItemNumberCollectionTransfer;

    /**
     * @param list<string> $ownerKeys
     *
     * @return array<string, int>
     */
    public function countCustomerItemNumbersGroupedByOwnerKey(array $ownerKeys): array;

    /**
     * @param list<int> $companyIds
     *
     * @return list<int>
     */
    public function getExistingCompanyIds(array $companyIds): array;

    /**
     * @param list<int> $companyBusinessUnitIds
     *
     * @return array<int, int>
     */
    public function getCompanyIdsIndexedByCompanyBusinessUnitIds(array $companyBusinessUnitIds): array;

    /**
     * @param list<int> $companyIds
     * @param list<int> $customerIds
     *
     * @return array<int, list<int>>
     */
    public function getCompanyUserCustomerIdsGroupedByIdCompany(array $companyIds, array $customerIds): array;

    /**
     * @param list<int> $productConcreteIds
     *
     * @return list<int>
     */
    public function getExistingProductConcreteIds(array $productConcreteIds): array;

    public function findIdCompanyByKey(string $companyKey): ?int;

    public function findCustomerItemNumberOwnerByCompanyBusinessUnitKey(string $companyBusinessUnitKey): ?CustomerItemNumberOwnerTransfer;

    public function findIdCustomerByCustomerReference(string $customerReference): ?int;

    public function findCustomerNameByIdCustomer(int $idCustomer): ?string;

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function getCustomerItemNumbersForSearchPublish(array $customerItemNumberIds): array;

    /**
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer> Only `idCustomerItemNumber` is set.
     */
    public function getCustomerItemNumbersForPublishTrigger(int $offset, int $limit): array;

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberSearchTransfer>
     */
    public function getCustomerItemNumberSearchesByCustomerItemNumberIds(array $customerItemNumberIds): array;

    /**
     * @param list<string> $ownerKeys
     *
     * @return list<string>
     */
    public function getOwnerKeysWithCustomerItemNumberStorage(array $ownerKeys): array;

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getCustomerItemNumberSearchSynchronizationDataTransfers(FilterTransfer $filterTransfer, array $customerItemNumberIds): array;

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getCustomerItemNumberStorageSynchronizationDataTransfers(FilterTransfer $filterTransfer, array $customerItemNumberIds): array;
}
