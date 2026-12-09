<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberOwnerResolver implements CustomerItemNumberOwnerResolverInterface
{
    public function __construct(
        protected ProductExperienceManagementServiceInterface $productExperienceManagementService,
        protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository,
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
    ) {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function resolveOwners(
        ArrayObject $customerItemNumberTransfers,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer = null,
    ): ArrayObject {
        if ($companyUserCustomerItemNumberOwnerTransfer !== null) {
            return $this->setOwner($customerItemNumberTransfers, $companyUserCustomerItemNumberOwnerTransfer);
        }

        $companyIdsIndexedByCompanyBusinessUnitIds = $this->productExperienceManagementRepository->getCompanyIdsIndexedByCompanyBusinessUnitIds(
            $this->extractIds($customerItemNumberTransfers, CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT),
        );

        $customerItemNumberOwnerTransfers = [];

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $customerItemNumberOwnerTransfers[$index] = $this->productExperienceManagementService->buildCustomerItemNumberOwner(
                $this->createOwnerInput($customerItemNumberTransfer, $companyIdsIndexedByCompanyBusinessUnitIds),
            );
        }

        $existingCompanyIds = array_flip($this->productExperienceManagementRepository->getExistingCompanyIds(
            $this->extractOwnerIds($customerItemNumberOwnerTransfers, CustomerItemNumberOwnerTransfer::ID_COMPANY),
        ));
        $companyUserCustomerIdsGroupedByIdCompany = $this->productExperienceManagementRepository->getCompanyUserCustomerIdsGroupedByIdCompany(
            $this->extractOwnerIds($customerItemNumberOwnerTransfers, CustomerItemNumberOwnerTransfer::ID_COMPANY),
            $this->extractOwnerIds($customerItemNumberOwnerTransfers, CustomerItemNumberOwnerTransfer::ID_CUSTOMER),
        );

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $customerItemNumberOwnerTransfer = $customerItemNumberOwnerTransfers[$index];
            $isOwnerKnown = $this->isOwnerKnown(
                $customerItemNumberOwnerTransfer,
                $existingCompanyIds,
                $companyIdsIndexedByCompanyBusinessUnitIds,
                $companyUserCustomerIdsGroupedByIdCompany,
            );

            $customerItemNumberTransfer->setOwnerKey($isOwnerKnown ? $customerItemNumberOwnerTransfer->getOwnerKey() : null);

            if (!$isOwnerKnown) {
                continue;
            }

            $customerItemNumberTransfer
                ->setIdCompany($customerItemNumberOwnerTransfer->getIdCompany())
                ->setIdCompanyBusinessUnit($customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit())
                ->setIdCustomer($customerItemNumberOwnerTransfer->getIdCustomer());
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function setOwner(
        ArrayObject $customerItemNumberTransfers,
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
    ): ArrayObject {
        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $customerItemNumberTransfer
                ->setOwnerKey($customerItemNumberOwnerTransfer->getOwnerKey())
                ->setIdCompany($customerItemNumberOwnerTransfer->getIdCompany())
                ->setIdCompanyBusinessUnit($customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit())
                ->setIdCustomer($customerItemNumberOwnerTransfer->getIdCustomer());
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param array<int, int> $companyIdsIndexedByCompanyBusinessUnitIds
     */
    protected function createOwnerInput(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        array $companyIdsIndexedByCompanyBusinessUnitIds,
    ): CustomerItemNumberOwnerTransfer {
        $customerItemNumberOwnerTransfer = (new CustomerItemNumberOwnerTransfer())
            ->setIdCompany($customerItemNumberTransfer->getIdCompany())
            ->setIdCompanyBusinessUnit($customerItemNumberTransfer->getIdCompanyBusinessUnit())
            ->setIdCustomer($customerItemNumberTransfer->getIdCustomer());

        $isCompanyBusinessUnitLevel = $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel()
            === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;

        if (!$isCompanyBusinessUnitLevel || $customerItemNumberOwnerTransfer->getIdCompany() !== null) {
            return $customerItemNumberOwnerTransfer;
        }

        return $customerItemNumberOwnerTransfer->setIdCompany(
            $companyIdsIndexedByCompanyBusinessUnitIds[(int)$customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit()] ?? null,
        );
    }

    /**
     * @param array<int, int> $existingCompanyIds
     * @param array<int, int> $companyIdsIndexedByCompanyBusinessUnitIds
     * @param array<int, list<int>> $companyUserCustomerIdsGroupedByIdCompany
     */
    protected function isOwnerKnown(
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
        array $existingCompanyIds,
        array $companyIdsIndexedByCompanyBusinessUnitIds,
        array $companyUserCustomerIdsGroupedByIdCompany,
    ): bool {
        $idCompany = $customerItemNumberOwnerTransfer->getIdCompany();

        if ($customerItemNumberOwnerTransfer->getOwnerKey() === null || $idCompany === null || !isset($existingCompanyIds[$idCompany])) {
            return false;
        }

        $idCompanyBusinessUnit = $customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit();

        if ($idCompanyBusinessUnit !== null && ($companyIdsIndexedByCompanyBusinessUnitIds[$idCompanyBusinessUnit] ?? null) !== $idCompany) {
            return false;
        }

        $idCustomer = $customerItemNumberOwnerTransfer->getIdCustomer();

        return $idCustomer === null || in_array($idCustomer, $companyUserCustomerIdsGroupedByIdCompany[$idCompany] ?? [], true);
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return list<int>
     */
    protected function extractIds(ArrayObject $customerItemNumberTransfers, string $propertyName): array
    {
        $ids = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $ids[] = $customerItemNumberTransfer->offsetGet($propertyName);
        }

        return $this->filterIds($ids);
    }

    /**
     * @param array<array-key, \Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer> $customerItemNumberOwnerTransfers
     *
     * @return list<int>
     */
    protected function extractOwnerIds(array $customerItemNumberOwnerTransfers, string $propertyName): array
    {
        $ids = [];

        foreach ($customerItemNumberOwnerTransfers as $customerItemNumberOwnerTransfer) {
            $ids[] = $customerItemNumberOwnerTransfer->offsetGet($propertyName);
        }

        return $this->filterIds($ids);
    }

    /**
     * @param array<mixed> $ids
     *
     * @return list<int>
     */
    protected function filterIds(array $ids): array
    {
        return array_values(array_unique(array_filter($ids, static fn (mixed $id): bool => is_int($id))));
    }
}
