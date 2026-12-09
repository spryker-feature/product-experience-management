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
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberLastChangeExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\PersistedCustomerItemNumberExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberAccessValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface;

/**
 * Resolves no owner. The owner of the company user of a storefront request arrives as an argument,
 * because the caller already needs it before it reaches the update path.
 */
class CustomerItemNumberUpdater implements CustomerItemNumberUpdaterInterface
{
    public function __construct(
        protected CustomerItemNumberNormalizerInterface $customerItemNumberNormalizer,
        protected PersistedCustomerItemNumberExpanderInterface $persistedCustomerItemNumberExpander,
        protected CustomerItemNumberValidatorInterface $customerItemNumberValidator,
        protected CustomerItemNumberCollectionPersisterInterface $customerItemNumberCollectionPersister,
        protected ProductExperienceManagementEntityManagerInterface $productExperienceManagementEntityManager,
        protected CustomerItemNumberAccessValidatorInterface $customerItemNumberAccessValidator,
        protected CustomerItemNumberLastChangeExpanderInterface $customerItemNumberLastChangeExpander,
    ) {
    }

    public function updateCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberTransfers = $this->customerItemNumberNormalizer->normalizeForUpdate(
            $customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers(),
        );
        $customerItemNumberTransfers = $this->persistedCustomerItemNumberExpander->expand($customerItemNumberTransfers);
        $customerItemNumberTransfers = $this->customerItemNumberLastChangeExpander->expand(
            $customerItemNumberTransfers,
            $customerItemNumberCollectionRequestTransfer->getIdCompanyUser(),
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
        );

        return $this->customerItemNumberCollectionPersister->persist(
            $customerItemNumberTransfers,
            $this->customerItemNumberValidator->validate(
                $customerItemNumberTransfers,
                $this->validateAccess(
                    $customerItemNumberTransfers,
                    $customerItemNumberCollectionRequestTransfer,
                    $companyUserCustomerItemNumberOwnerTransfer,
                ),
            ),
            $customerItemNumberCollectionRequestTransfer->getIsTransactional(),
            fn (CustomerItemNumberTransfer $customerItemNumberTransfer): ?CustomerItemNumberTransfer => $this->productExperienceManagementEntityManager
                ->updateCustomerItemNumber($customerItemNumberTransfer),
        );
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function validateAccess(
        ArrayObject $customerItemNumberTransfers,
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
        ?CustomerItemNumberOwnerTransfer $companyUserCustomerItemNumberOwnerTransfer,
    ): ErrorCollectionTransfer {
        if ($companyUserCustomerItemNumberOwnerTransfer === null) {
            return new ErrorCollectionTransfer();
        }

        return $this->customerItemNumberAccessValidator->validate(
            $customerItemNumberTransfers,
            $customerItemNumberCollectionRequestTransfer->getIdCompanyUserOrFail(),
            $companyUserCustomerItemNumberOwnerTransfer,
            true,
        );
    }
}
