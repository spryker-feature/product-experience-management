<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface;

class CustomerItemNumberReader implements CustomerItemNumberReaderInterface
{
    public function __construct(
        protected ProductExperienceManagementFacadeInterface $productExperienceManagementFacade,
    ) {
    }

    public function findCustomerItemNumber(int $idCustomerItemNumber): ?CustomerItemNumberTransfer
    {
        $customerItemNumberCollectionTransfer = $this->productExperienceManagementFacade->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())->addIdCustomerItemNumber($idCustomerItemNumber),
            ),
        );

        $customerItemNumberTransfers = $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getArrayCopy();

        return reset($customerItemNumberTransfers) ?: null;
    }

    public function findOwnerCustomerItemNumberOfProduct(
        CustomerItemNumberTransfer $customerItemNumberTransfer
    ): ?CustomerItemNumberTransfer {
        $customerItemNumberConditionsTransfer = $this->createOwnerConditions($customerItemNumberTransfer);

        if ($customerItemNumberConditionsTransfer === null) {
            return null;
        }

        $customerItemNumberCollectionTransfer = $this->productExperienceManagementFacade->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())
                ->setCustomerItemNumberConditions($customerItemNumberConditionsTransfer),
        );

        $customerItemNumberTransfers = $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getArrayCopy();

        return reset($customerItemNumberTransfers) ?: null;
    }

    protected function createOwnerConditions(
        CustomerItemNumberTransfer $customerItemNumberTransfer
    ): ?CustomerItemNumberConditionsTransfer {
        $customerItemNumberConditionsTransfer = new CustomerItemNumberConditionsTransfer();

        if (!$this->addProductToConditions($customerItemNumberTransfer, $customerItemNumberConditionsTransfer)) {
            return null;
        }

        $idCompany = $customerItemNumberTransfer->getIdCompany();
        $idCompanyBusinessUnit = $customerItemNumberTransfer->getIdCompanyBusinessUnit();
        $idCustomer = $customerItemNumberTransfer->getIdCustomer();

        if ($idCompany === null && $idCompanyBusinessUnit === null && $idCustomer === null) {
            return null;
        }

        if ($idCompany !== null) {
            $customerItemNumberConditionsTransfer->addIdCompany($idCompany);
        }

        if ($idCompanyBusinessUnit !== null) {
            $customerItemNumberConditionsTransfer->addIdCompanyBusinessUnit($idCompanyBusinessUnit);
        }

        if ($idCustomer !== null) {
            $customerItemNumberConditionsTransfer->addIdCustomer($idCustomer);
        }

        return $customerItemNumberConditionsTransfer;
    }

    protected function addProductToConditions(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer
    ): bool {
        $idProductConcrete = $customerItemNumberTransfer->getIdProductConcrete();

        if ($idProductConcrete !== null) {
            $customerItemNumberConditionsTransfer->addIdProductConcrete($idProductConcrete);

            return true;
        }

        $sku = $customerItemNumberTransfer->getSku();

        if ($sku === null) {
            return false;
        }

        $customerItemNumberConditionsTransfer->addSku($sku);

        return true;
    }
}
