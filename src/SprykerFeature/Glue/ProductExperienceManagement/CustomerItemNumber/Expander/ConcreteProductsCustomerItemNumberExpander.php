<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Glue\ProductExperienceManagement\CustomerItemNumber\Expander;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;

class ConcreteProductsCustomerItemNumberExpander implements ConcreteProductsCustomerItemNumberExpanderInterface
{
    public function __construct(
        protected readonly ProductExperienceManagementClientInterface $productExperienceManagementClient,
    ) {
    }

    public function expand(array $concreteProductsRestAttributesTransfers, ?CustomerTransfer $customerTransfer = null): array
    {
        $companyUserTransfer = $customerTransfer?->getCompanyUserTransfer();

        if ($companyUserTransfer === null || $concreteProductsRestAttributesTransfers === []) {
            return $concreteProductsRestAttributesTransfers;
        }

        $customerItemNumberCriteriaTransfer = (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
            (new CustomerItemNumberConditionsTransfer())
                ->setCompanyUser($companyUserTransfer)
                ->setProductConcreteIds(array_keys($concreteProductsRestAttributesTransfers)),
        );
        $itemNumbersByIdProductConcrete = [];

        foreach ($this->productExperienceManagementClient->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer)->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $itemNumbersByIdProductConcrete[$customerItemNumberTransfer->getIdProductConcreteOrFail()] = $customerItemNumberTransfer->getItemNumberOrFail();
        }

        foreach ($concreteProductsRestAttributesTransfers as $idProductConcrete => $concreteProductsRestAttributesTransfer) {
            $concreteProductsRestAttributesTransfer->setCustomerItemNumber($itemNumbersByIdProductConcrete[$idProductConcrete] ?? null);
        }

        return $concreteProductsRestAttributesTransfers;
    }
}
