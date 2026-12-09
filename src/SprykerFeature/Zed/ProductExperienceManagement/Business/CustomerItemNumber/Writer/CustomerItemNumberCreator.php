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
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberCreateExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\ProductConcreteCustomerItemNumberExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberAccessValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface;

/**
 * Resolves no owner. Every item is expected to arrive with its owner already resolved: `ownerKey` set,
 * or null when the owner the item names does not exist. The owner of the company user of a storefront
 * request arrives the same way, as an argument. Both callers need the owner before they reach the create
 * path, so resolving it again here would repeat the reads it costs.
 */
class CustomerItemNumberCreator implements CustomerItemNumberCreatorInterface
{
    public function __construct(
        protected CustomerItemNumberNormalizerInterface $customerItemNumberNormalizer,
        protected ProductConcreteCustomerItemNumberExpanderInterface $productConcreteCustomerItemNumberExpander,
        protected CustomerItemNumberValidatorInterface $customerItemNumberValidator,
        protected CustomerItemNumberCollectionPersisterInterface $customerItemNumberCollectionPersister,
        protected ProductExperienceManagementEntityManagerInterface $productExperienceManagementEntityManager,
        protected CustomerItemNumberAccessValidatorInterface $customerItemNumberAccessValidator,
        protected CustomerItemNumberCreateExpanderInterface $customerItemNumberCreateExpander,
    ) {
    }

    public function createCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberTransfers = $this->customerItemNumberNormalizer->normalizeForCreate(
            $customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers(),
        );
        $customerItemNumberTransfers = $this->productConcreteCustomerItemNumberExpander->expand($customerItemNumberTransfers);

        if ($companyUserCustomerItemNumberOwnerTransfer === null) {
            return $this->persist($customerItemNumberCollectionRequestTransfer, $customerItemNumberTransfers, new ErrorCollectionTransfer());
        }

        return $this->persist(
            $customerItemNumberCollectionRequestTransfer,
            $customerItemNumberTransfers,
            $this->customerItemNumberAccessValidator->validate(
                $customerItemNumberTransfers,
                $customerItemNumberCollectionRequestTransfer->getIdCompanyUserOrFail(),
                $companyUserCustomerItemNumberOwnerTransfer,
                false,
            ),
        );
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function persist(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        ArrayObject $customerItemNumberTransfers,
        ErrorCollectionTransfer $accessErrorCollectionTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberTransfers = $this->customerItemNumberCreateExpander->expand(
            $customerItemNumberTransfers,
            $customerItemNumberCollectionRequestTransfer->getIdCompanyUser(),
        );

        return $this->customerItemNumberCollectionPersister->persist(
            $customerItemNumberTransfers,
            $this->customerItemNumberValidator->validate($customerItemNumberTransfers, $accessErrorCollectionTransfer),
            $customerItemNumberCollectionRequestTransfer->getIsTransactional(),
            fn (CustomerItemNumberTransfer $customerItemNumberTransfer): ?CustomerItemNumberTransfer => $this->writeCustomerItemNumber($customerItemNumberTransfer),
        );
    }

    protected function writeCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): ?CustomerItemNumberTransfer
    {
        if ($customerItemNumberTransfer->getIdCustomerItemNumber() === null) {
            return $this->productExperienceManagementEntityManager->createCustomerItemNumber($customerItemNumberTransfer);
        }

        return $this->productExperienceManagementEntityManager->updateCustomerItemNumber($customerItemNumberTransfer);
    }
}
