<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CompanyUserCustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

/**
 * Runs update and create one after the other. Each operation has its own transaction: the facade methods
 * that it calls must not run inside an open transaction of the caller (see the facade specification).
 */
class CustomerItemNumberSaver implements CustomerItemNumberSaverInterface
{
    protected const string KEY_PATTERN_PRODUCT_CONCRETE = '%s|id:%d';

    protected const string KEY_PATTERN_SKU = '%s|sku:%s';

    public function __construct(
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
        protected CustomerItemNumberCreatorInterface $customerItemNumberCreator,
        protected CustomerItemNumberUpdaterInterface $customerItemNumberUpdater,
        protected ProductFacadeInterface $productFacade,
        protected CustomerItemNumberOwnerResolverInterface $customerItemNumberOwnerResolver,
        protected CompanyUserCustomerItemNumberOwnerResolverInterface $companyUserCustomerItemNumberOwnerResolver,
    ) {
    }

    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberTransfers = $customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers();
        $companyUserCustomerItemNumberOwnerTransfer = $this->findCompanyUserCustomerItemNumberOwner(
            $customerItemNumberCollectionRequestTransfer->getIdCompanyUser(),
        );
        $ownerKeysByIndex = $this->resolveOwnerKeysByIndex($customerItemNumberTransfers, $companyUserCustomerItemNumberOwnerTransfer);
        $persistedCustomerItemNumbersByOwnerProduct = $this->indexPersistedCustomerItemNumbersByOwnerProduct(
            $this->getPersistedCustomerItemNumbers($customerItemNumberTransfers, $ownerKeysByIndex),
        );
        $persistedOwnerlessCustomerItemNumbersById = $this->getPersistedOwnerlessCustomerItemNumbersToDeactivate(
            $customerItemNumberTransfers,
            $ownerKeysByIndex,
            $companyUserCustomerItemNumberOwnerTransfer,
        );
        $customerItemNumberTransfersToUpdate = [];
        $customerItemNumberTransfersToCreate = [];

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $ownerKey = $ownerKeysByIndex[$index] ?? null;
            $persistedCustomerItemNumberTransfer = $this->findPersistedCustomerItemNumber(
                $customerItemNumberTransfer,
                $ownerKey,
                $persistedCustomerItemNumbersByOwnerProduct,
            );

            if ($persistedCustomerItemNumberTransfer !== null && $persistedCustomerItemNumberTransfer->getIsActive()) {
                $customerItemNumberTransfersToUpdate[$index] = $this->createUpdateTransfer(
                    $customerItemNumberTransfer,
                    $persistedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                );

                continue;
            }

            // A row outlives its owner when the company user of a customer-level owner is removed. Switching it off is the
            // only change it accepts: a rename or an activation goes on to the create path and gets OWNER_NOT_FOUND.
            if ($this->isDeactivationOfOwnerlessCustomerItemNumber($customerItemNumberTransfer, $ownerKey, $persistedOwnerlessCustomerItemNumbersById)) {
                $customerItemNumberTransfersToUpdate[$index] = $this->createUpdateTransfer(
                    $customerItemNumberTransfer,
                    $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                );

                continue;
            }

            $customerItemNumberTransfersToCreate[$index] = $customerItemNumberTransfer;
        }

        $customerItemNumberCollectionResponseTransfer = new CustomerItemNumberCollectionResponseTransfer();
        $customerItemNumberCollectionResponseTransfer = $this->update(
            $customerItemNumberCollectionResponseTransfer,
            $customerItemNumberCollectionRequestTransfer,
            $customerItemNumberTransfersToUpdate,
            $companyUserCustomerItemNumberOwnerTransfer,
        );
        $customerItemNumberCollectionResponseTransfer = $this->create(
            $customerItemNumberCollectionResponseTransfer,
            $customerItemNumberCollectionRequestTransfer,
            $customerItemNumberTransfersToCreate,
            $companyUserCustomerItemNumberOwnerTransfer,
        );

        $customerItemNumbers = $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers();
        $customerItemNumbers->ksort();

        return $customerItemNumberCollectionResponseTransfer->setCustomerItemNumbers($customerItemNumbers);
    }

    /**
     * @param array<int|string, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function update(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        array $customerItemNumberTransfers,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        if ($customerItemNumberTransfers === []) {
            return $customerItemNumberCollectionResponseTransfer;
        }

        $operationResponseTransfer = $this->customerItemNumberUpdater->updateCustomerItemNumberCollection(
            $this->createOperationRequest($customerItemNumberCollectionRequestTransfer, $customerItemNumberTransfers),
            $companyUserCustomerItemNumberOwnerTransfer,
        );

        return $this->mergeOperationResponse($customerItemNumberCollectionResponseTransfer, $operationResponseTransfer, array_keys($customerItemNumberTransfers));
    }

    /**
     * @param array<int|string, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function create(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        array $customerItemNumberTransfers,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        if ($customerItemNumberTransfers === []) {
            return $customerItemNumberCollectionResponseTransfer;
        }

        $operationResponseTransfer = $this->customerItemNumberCreator->createCustomerItemNumberCollection(
            $this->createOperationRequest($customerItemNumberCollectionRequestTransfer, $customerItemNumberTransfers),
            $companyUserCustomerItemNumberOwnerTransfer,
        );

        return $this->mergeOperationResponse($customerItemNumberCollectionResponseTransfer, $operationResponseTransfer, array_keys($customerItemNumberTransfers));
    }

    /**
     * @param array<int|string, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function createOperationRequest(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        array $customerItemNumberTransfers,
    ): CustomerItemNumberCollectionRequestTransfer {
        return (new CustomerItemNumberCollectionRequestTransfer())
            ->setCustomerItemNumbers(new ArrayObject(array_values($customerItemNumberTransfers)))
            ->setIsTransactional($customerItemNumberCollectionRequestTransfer->getIsTransactional())
            ->setIdCompanyUser($customerItemNumberCollectionRequestTransfer->getIdCompanyUser());
    }

    /**
     * Maps the item positions of one operation back to the positions in the save request.
     *
     * @param list<int|string> $requestIndexes
     */
    protected function mergeOperationResponse(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        CustomerItemNumberCollectionResponseTransfer $operationResponseTransfer,
        array $requestIndexes,
    ): CustomerItemNumberCollectionResponseTransfer {
        foreach ($operationResponseTransfer->getCustomerItemNumbers() as $operationIndex => $customerItemNumberTransfer) {
            $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->offsetSet(
                $requestIndexes[$operationIndex],
                $customerItemNumberTransfer,
            );
        }

        foreach ($operationResponseTransfer->getErrors() as $errorTransfer) {
            $customerItemNumberCollectionResponseTransfer->addError(
                (new ErrorTransfer())
                    ->fromArray($errorTransfer->toArray(), true)
                    ->setEntityIdentifier((string)$requestIndexes[(int)$errorTransfer->getEntityIdentifier()]),
            );
        }

        return $customerItemNumberCollectionResponseTransfer;
    }

    /**
     * The caller may name only the fields it wants changed, so a status, a source and a user name are
     * carried over only when they were given. A blind copy would write the status as false and deactivate
     * the row a storefront caller only meant to rename.
     */
    protected function createUpdateTransfer(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        int $idCustomerItemNumber,
    ): CustomerItemNumberTransfer {
        $updateCustomerItemNumberTransfer = (new CustomerItemNumberTransfer())
            ->setIdCustomerItemNumber($idCustomerItemNumber)
            ->setItemNumber($customerItemNumberTransfer->getItemNumber());

        if ($customerItemNumberTransfer->getIsActive() !== null) {
            $updateCustomerItemNumberTransfer->setIsActive($customerItemNumberTransfer->getIsActive());
        }

        if ($customerItemNumberTransfer->getSource() !== null) {
            $updateCustomerItemNumberTransfer->setSource($customerItemNumberTransfer->getSource());
        }

        if ($customerItemNumberTransfer->getUpdatedBy() !== null) {
            $updateCustomerItemNumberTransfer->setUpdatedBy($customerItemNumberTransfer->getUpdatedBy());
        }

        return $updateCustomerItemNumberTransfer;
    }

    /**
     * A storefront request names its owner through the company user that sends it, and every item of the
     * request takes that owner. A Back Office request names no company user, and each item takes the owner it
     * names itself.
     */
    protected function findCompanyUserCustomerItemNumberOwner(?int $idCompanyUser): ?CustomerItemNumberOwnerTransfer
    {
        if ($idCompanyUser === null) {
            return null;
        }

        return $this->companyUserCustomerItemNumberOwnerResolver->resolveOwner($idCompanyUser);
    }

    /**
     * The owner of an item decides which persisted row it may collide with. Resolving writes the owner onto the
     * item transfers the create path later receives, so the create path does not resolve again. An item whose
     * owner cannot be resolved gets a null key, matches no persisted row, and is reported as `OWNER_NOT_FOUND`
     * by the create path.
     *
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return array<array-key, string|null>
     */
    protected function resolveOwnerKeysByIndex(
        ArrayObject $customerItemNumberTransfers,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): array {
        $resolvedCustomerItemNumberTransfers = $this->customerItemNumberOwnerResolver->resolveOwners(
            $customerItemNumberTransfers,
            $companyUserCustomerItemNumberOwnerTransfer,
        );

        $ownerKeysByIndex = [];

        foreach ($resolvedCustomerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $ownerKeysByIndex[$index] = $customerItemNumberTransfer->getOwnerKey();
        }

        return $ownerKeysByIndex;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     * @param array<array-key, string|null> $ownerKeysByIndex
     *
     * @return array<int, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function getPersistedOwnerlessCustomerItemNumbersToDeactivate(
        ArrayObject $customerItemNumberTransfers,
        array $ownerKeysByIndex,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): array {
        // A storefront request always has the owner of its company user and must never reach a row by an id it sends.
        if ($companyUserCustomerItemNumberOwnerTransfer !== null) {
            return [];
        }

        $customerItemNumberIds = [];

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $isOwnerResolved = ($ownerKeysByIndex[$index] ?? null) !== null;

            if ($isOwnerResolved) {
                continue;
            }

            if ($customerItemNumberTransfer->getIsActive() !== false) {
                continue;
            }

            $idCustomerItemNumber = $customerItemNumberTransfer->getIdCustomerItemNumber();

            if ($idCustomerItemNumber === null) {
                continue;
            }

            $customerItemNumberIds[] = $idCustomerItemNumber;
        }

        return $this->customerItemNumberReader->getCustomerItemNumbersIndexedById($customerItemNumberIds);
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $persistedOwnerlessCustomerItemNumbersById
     */
    protected function isDeactivationOfOwnerlessCustomerItemNumber(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        ?string $ownerKey,
        array $persistedOwnerlessCustomerItemNumbersById,
    ): bool {
        if ($ownerKey !== null) {
            return false;
        }

        $idCustomerItemNumber = $customerItemNumberTransfer->getIdCustomerItemNumber();

        if ($idCustomerItemNumber === null) {
            return false;
        }

        $persistedCustomerItemNumberTransfer = $persistedOwnerlessCustomerItemNumbersById[$idCustomerItemNumber] ?? null;

        if ($persistedCustomerItemNumberTransfer === null) {
            return false;
        }

        if ($customerItemNumberTransfer->getIsActive() !== false) {
            return false;
        }

        return $customerItemNumberTransfer->getItemNumber() === $persistedCustomerItemNumberTransfer->getItemNumber();
    }

    /**
     * Reads the rows the request can collide with, scoped to the owners of the request. Without that scope the
     * read spans every owner, and an item would be matched against the row of another company.
     *
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     * @param array<array-key, string|null> $ownerKeysByIndex
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function getPersistedCustomerItemNumbers(
        ArrayObject $customerItemNumberTransfers,
        array $ownerKeysByIndex,
    ): array {
        $ownerKeys = array_values(array_unique(array_filter($ownerKeysByIndex, static fn (?string $ownerKey): bool => $ownerKey !== null)));
        $productSkus = $this->getRequestedProductSkus($customerItemNumberTransfers);

        if ($ownerKeys === [] || $productSkus === []) {
            return [];
        }

        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setOwnerKeys($ownerKeys)
                    ->setSkus($productSkus),
            ),
        );

        return array_values($customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getArrayCopy());
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return list<string>
     */
    protected function getRequestedProductSkus(ArrayObject $customerItemNumberTransfers): array
    {
        $productConcreteIds = [];
        $skus = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIdProductConcrete() !== null) {
                $productConcreteIds[] = $customerItemNumberTransfer->getIdProductConcrete();

                continue;
            }

            if ($customerItemNumberTransfer->getSku() !== null) {
                $skus[] = $customerItemNumberTransfer->getSku();
            }
        }

        $productSkusByProductIds = $this->productFacade->getProductConcreteSkusByConcreteIds($productConcreteIds);

        return array_values(array_unique(array_merge(array_keys($productSkusByProductIds), $skus)));
    }

    /**
     * A persisted row is reachable by the product id or by the sku, because an item may name either one, so it
     * is indexed under both. The owner is part of the key: an item only ever collides with its own owner's row.
     *
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberTransfer> $persistedCustomerItemNumberTransfers
     *
     * @return array<string, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function indexPersistedCustomerItemNumbersByOwnerProduct(array $persistedCustomerItemNumberTransfers): array
    {
        $persistedCustomerItemNumbersByOwnerProduct = [];

        foreach ($persistedCustomerItemNumberTransfers as $persistedCustomerItemNumberTransfer) {
            $ownerKey = $persistedCustomerItemNumberTransfer->getOwnerKey();

            if ($ownerKey === null) {
                continue;
            }

            $idProductConcrete = $persistedCustomerItemNumberTransfer->getIdProductConcrete();

            if ($idProductConcrete !== null) {
                $key = sprintf(static::KEY_PATTERN_PRODUCT_CONCRETE, $ownerKey, $idProductConcrete);
                $persistedCustomerItemNumbersByOwnerProduct[$key] = $persistedCustomerItemNumberTransfer;
            }

            $sku = $persistedCustomerItemNumberTransfer->getSku();

            if ($sku !== null) {
                $key = sprintf(static::KEY_PATTERN_SKU, $ownerKey, $sku);
                $persistedCustomerItemNumbersByOwnerProduct[$key] = $persistedCustomerItemNumberTransfer;
            }
        }

        return $persistedCustomerItemNumbersByOwnerProduct;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $persistedCustomerItemNumbersByOwnerProduct
     */
    protected function findPersistedCustomerItemNumber(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        ?string $ownerKey,
        array $persistedCustomerItemNumbersByOwnerProduct,
    ): ?CustomerItemNumberTransfer {
        if ($ownerKey === null) {
            return null;
        }

        $idProductConcrete = $customerItemNumberTransfer->getIdProductConcrete();

        if ($idProductConcrete !== null) {
            return $persistedCustomerItemNumbersByOwnerProduct[sprintf(static::KEY_PATTERN_PRODUCT_CONCRETE, $ownerKey, $idProductConcrete)] ?? null;
        }

        $sku = $customerItemNumberTransfer->getSku();

        if ($sku === null) {
            return null;
        }

        return $persistedCustomerItemNumbersByOwnerProduct[sprintf(static::KEY_PATTERN_SKU, $ownerKey, $sku)] ?? null;
    }
}
