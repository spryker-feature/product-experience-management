<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use ArrayObject;
use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberLastChangeExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CompanyUserCustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberAccessValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface;

/**
 * Resolves the owner of the company user of the request once, and passes it on. Every step below needs
 * it, and resolving it again costs a read of the company user each time.
 */
class CustomerItemNumberDeleter implements CustomerItemNumberDeleterInterface
{
    public function __construct(
        protected CustomerItemNumberNormalizerInterface $customerItemNumberNormalizer,
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
        protected CustomerItemNumberValidatorInterface $customerItemNumberValidator,
        protected CustomerItemNumberCollectionPersisterInterface $customerItemNumberCollectionPersister,
        protected ProductExperienceManagementEntityManagerInterface $productExperienceManagementEntityManager,
        protected CompanyUserCustomerItemNumberOwnerResolverInterface $companyUserCustomerItemNumberOwnerResolver,
        protected CustomerItemNumberAccessValidatorInterface $customerItemNumberAccessValidator,
        protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator,
        protected CustomerItemNumberLastChangeExpanderInterface $customerItemNumberLastChangeExpander,
    ) {
    }

    public function deleteCustomerItemNumberCollection(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $idCompanyUser = $customerItemNumberCollectionDeleteRequestTransfer->getIdCompanyUser();
        $productConcreteIds = $customerItemNumberCollectionDeleteRequestTransfer->getProductConcreteIds();

        if ($idCompanyUser === null) {
            return $this->createOwnerNotFoundResponse(
                $productConcreteIds !== [] ? $productConcreteIds : $customerItemNumberCollectionDeleteRequestTransfer->getCustomerItemNumberIds(),
            );
        }

        $companyUserCustomerItemNumberOwnerTransfer = $this->companyUserCustomerItemNumberOwnerResolver->resolveOwner($idCompanyUser);

        if ($productConcreteIds !== []) {
            return $this->deleteCustomerItemNumberCollectionByProductConcreteIds(
                $customerItemNumberCollectionDeleteRequestTransfer,
                $idCompanyUser,
                $companyUserCustomerItemNumberOwnerTransfer,
            );
        }

        return $this->deactivateCustomerItemNumbersByIds(
            $customerItemNumberCollectionDeleteRequestTransfer->getCustomerItemNumberIds(),
            $customerItemNumberCollectionDeleteRequestTransfer->getIsTransactional(),
            $idCompanyUser,
            $companyUserCustomerItemNumberOwnerTransfer,
        );
    }

    /**
     * @param array<int> $customerItemNumberIds
     */
    protected function deactivateCustomerItemNumbersByIds(
        array $customerItemNumberIds,
        ?bool $isTransactional,
        int $idCompanyUser,
        CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberTransfers = $this->customerItemNumberNormalizer->normalizeForDelete($customerItemNumberIds);
        $customerItemNumberTransfers = $this->replaceWithPersistedCustomerItemNumbers($customerItemNumberTransfers);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $customerItemNumberTransfer->setIsActive(false);
        }

        $customerItemNumberTransfers = $this->customerItemNumberLastChangeExpander->expand($customerItemNumberTransfers, $idCompanyUser);

        return $this->customerItemNumberCollectionPersister->persist(
            $customerItemNumberTransfers,
            $this->customerItemNumberValidator->validate(
                $customerItemNumberTransfers,
                $this->validateAccess($customerItemNumberTransfers, $idCompanyUser, $companyUserCustomerItemNumberOwnerTransfer),
            ),
            $isTransactional,
            fn (CustomerItemNumberTransfer $customerItemNumberTransfer): ?CustomerItemNumberTransfer => $this->productExperienceManagementEntityManager
                ->updateCustomerItemNumber($customerItemNumberTransfer),
        );
    }

    protected function deleteCustomerItemNumberCollectionByProductConcreteIds(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
        int $idCompanyUser,
        CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $productConcreteIds = $customerItemNumberCollectionDeleteRequestTransfer->getProductConcreteIds();

        if ($companyUserCustomerItemNumberOwnerTransfer->getOwnerKey() === null) {
            return $this->createOwnerNotFoundResponse($productConcreteIds);
        }

        $ownerCustomerItemNumberTransfers = $this->getOwnerCustomerItemNumbers(
            $productConcreteIds,
            $companyUserCustomerItemNumberOwnerTransfer->getOwnerKeyOrFail(),
        );

        if ($ownerCustomerItemNumberTransfers === []) {
            return new CustomerItemNumberCollectionResponseTransfer();
        }

        $customerItemNumberCollectionResponseTransfer = $this->deactivateCustomerItemNumbersByIds(
            array_map(
                static fn (CustomerItemNumberTransfer $customerItemNumberTransfer): int => $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                $ownerCustomerItemNumberTransfers,
            ),
            $customerItemNumberCollectionDeleteRequestTransfer->getIsTransactional(),
            $idCompanyUser,
            $companyUserCustomerItemNumberOwnerTransfer,
        );

        return $this->mapErrorIdentifiersToProductIndexes($customerItemNumberCollectionResponseTransfer, $ownerCustomerItemNumberTransfers, $productConcreteIds);
    }

    /**
     * Narrows by the owner key the caller already resolved. Naming the company user instead would make the
     * reader resolve the very same owner a second time.
     *
     * @param array<int> $productConcreteIds
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function getOwnerCustomerItemNumbers(array $productConcreteIds, string $ownerKey): array
    {
        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setOwnerKeys([$ownerKey])
                    ->setIsActive(true)
                    ->setProductConcreteIds(array_values(array_unique($productConcreteIds))),
            ),
        );

        return array_values($customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getArrayCopy());
    }

    /**
     * The error carries the position in the list the caller sent, which is `productConcreteIds` when it named
     * products and `customerItemNumberIds` otherwise.
     *
     * @param array<int> $requestedIds
     */
    protected function createOwnerNotFoundResponse(array $requestedIds): CustomerItemNumberCollectionResponseTransfer
    {
        $customerItemNumberCollectionResponseTransfer = new CustomerItemNumberCollectionResponseTransfer();

        foreach (array_keys($requestedIds) as $index) {
            $customerItemNumberCollectionResponseTransfer->addError($this->customerItemNumberErrorCreator->createError(
                $index,
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND,
            ));
        }

        return $customerItemNumberCollectionResponseTransfer;
    }

    /**
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberTransfer> $ownerCustomerItemNumberTransfers
     * @param array<int> $productConcreteIds
     */
    protected function mapErrorIdentifiersToProductIndexes(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        array $ownerCustomerItemNumberTransfers,
        array $productConcreteIds,
    ): CustomerItemNumberCollectionResponseTransfer {
        $errorTransfers = $customerItemNumberCollectionResponseTransfer->getErrors()->getArrayCopy();
        $customerItemNumberCollectionResponseTransfer->setErrors(new ArrayObject());

        foreach ($errorTransfers as $errorTransfer) {
            $idProductConcrete = $ownerCustomerItemNumberTransfers[(int)$errorTransfer->getEntityIdentifier()]->getIdProductConcrete();
            $productIndex = array_search($idProductConcrete, $productConcreteIds, true);

            $customerItemNumberCollectionResponseTransfer->addError(
                (new ErrorTransfer())
                    ->fromArray($errorTransfer->toArray(), true)
                    ->setEntityIdentifier((string)($productIndex === false ? $errorTransfer->getEntityIdentifier() : $productIndex)),
            );
        }

        return $customerItemNumberCollectionResponseTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function replaceWithPersistedCustomerItemNumbers(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $persistedCustomerItemNumberTransfers = $this->customerItemNumberReader->getCustomerItemNumbersIndexedById(
            array_values(array_unique(array_map(
                static fn (CustomerItemNumberTransfer $customerItemNumberTransfer): int => $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                $customerItemNumberTransfers->getArrayCopy(),
            ))),
        );

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $customerItemNumberTransfers->offsetSet(
                $index,
                $persistedCustomerItemNumberTransfers[$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()] ?? $customerItemNumberTransfer,
            );
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function validateAccess(
        ArrayObject $customerItemNumberTransfers,
        int $idCompanyUser,
        CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): ErrorCollectionTransfer {
        return $this->customerItemNumberAccessValidator->validate(
            $customerItemNumberTransfers,
            $idCompanyUser,
            $companyUserCustomerItemNumberOwnerTransfer,
            true,
        );
    }
}
