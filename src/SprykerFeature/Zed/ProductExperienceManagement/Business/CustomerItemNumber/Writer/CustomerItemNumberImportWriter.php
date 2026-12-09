<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

/**
 * An import names no company user, so the owner of a company user is never passed on.
 */
class CustomerItemNumberImportWriter implements CustomerItemNumberImportWriterInterface
{
    public function __construct(
        protected ProductExperienceManagementServiceInterface $productExperienceManagementService,
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
        protected CustomerItemNumberCreatorInterface $customerItemNumberCreator,
        protected CustomerItemNumberUpdaterInterface $customerItemNumberUpdater,
        protected CustomerItemNumberOwnerResolverInterface $customerItemNumberOwnerResolver,
    ) {
    }

    public function writeCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberCollectionResponseTransfer
    {
        $idPersistedCustomerItemNumber = $this->findIdPersistedCustomerItemNumber($customerItemNumberTransfer);

        if ($idPersistedCustomerItemNumber !== null) {
            return $this->customerItemNumberUpdater->updateCustomerItemNumberCollection(
                $this->createCollectionRequest(
                    $customerItemNumberTransfer->setIdCustomerItemNumber($idPersistedCustomerItemNumber),
                ),
                null,
            );
        }

        $customerItemNumberCollectionRequestTransfer = $this->createCollectionRequest($customerItemNumberTransfer);

        return $this->customerItemNumberCreator->createCustomerItemNumberCollection(
            $customerItemNumberCollectionRequestTransfer->setCustomerItemNumbers(
                $this->customerItemNumberOwnerResolver->resolveOwners(
                    $customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers(),
                ),
            ),
            null,
        );
    }

    protected function findIdPersistedCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): ?int
    {
        $ownerKey = $this->productExperienceManagementService->buildCustomerItemNumberOwner(
            (new CustomerItemNumberOwnerTransfer())
                ->setIdCompany($customerItemNumberTransfer->getIdCompany())
                ->setIdCompanyBusinessUnit($customerItemNumberTransfer->getIdCompanyBusinessUnit())
                ->setIdCustomer($customerItemNumberTransfer->getIdCustomer()),
        )->getOwnerKey();

        if ($ownerKey === null || $customerItemNumberTransfer->getIdProductConcrete() === null) {
            return null;
        }

        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->addOwnerKey($ownerKey)
                    ->addIdProductConcrete($customerItemNumberTransfer->getIdProductConcrete()),
            ),
        );

        if ($customerItemNumberCollectionTransfer->getCustomerItemNumbers()->count() === 0) {
            return null;
        }

        return $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getIdCustomerItemNumber();
    }

    protected function createCollectionRequest(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberCollectionRequestTransfer
    {
        return (new CustomerItemNumberCollectionRequestTransfer())
            ->addCustomerItemNumber($customerItemNumberTransfer)
            ->setIsTransactional(false);
    }
}
