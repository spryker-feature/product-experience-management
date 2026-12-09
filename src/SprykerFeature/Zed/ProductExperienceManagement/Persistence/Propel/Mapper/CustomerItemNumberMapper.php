<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumber;
use Propel\Runtime\Collection\Collection;

class CustomerItemNumberMapper
{
    public function mapCustomerItemNumberTransferToCustomerItemNumberEntity(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        SpyCustomerItemNumber $customerItemNumberEntity,
    ): SpyCustomerItemNumber {
        $customerItemNumberEntity->fromArray($customerItemNumberTransfer->modifiedToArray());

        return $customerItemNumberEntity
            ->setFkCompany($customerItemNumberTransfer->getIdCompanyOrFail())
            ->setFkCompanyBusinessUnit($customerItemNumberTransfer->getIdCompanyBusinessUnit())
            ->setFkCustomer($customerItemNumberTransfer->getIdCustomer())
            ->setFkProduct($customerItemNumberTransfer->getIdProductConcreteOrFail());
    }

    public function mapCustomerItemNumberEntityToCustomerItemNumberTransfer(
        SpyCustomerItemNumber $customerItemNumberEntity,
        CustomerItemNumberTransfer $customerItemNumberTransfer,
    ): CustomerItemNumberTransfer {
        return $customerItemNumberTransfer
            ->fromArray($customerItemNumberEntity->toArray(), true)
            ->setIdCompany($customerItemNumberEntity->getFkCompany())
            ->setIdCompanyBusinessUnit($customerItemNumberEntity->getFkCompanyBusinessUnit())
            ->setIdCustomer($customerItemNumberEntity->getFkCustomer())
            ->setIdProductConcrete($customerItemNumberEntity->getFkProduct());
    }

    public function mapCustomerItemNumberEntityToPersistedCustomerItemNumberTransfer(
        SpyCustomerItemNumber $customerItemNumberEntity,
        CustomerItemNumberTransfer $customerItemNumberTransfer,
    ): CustomerItemNumberTransfer {
        return $this->mapCustomerItemNumberEntityToCustomerItemNumberTransfer(
            $customerItemNumberEntity,
            (new CustomerItemNumberTransfer())->setSku($customerItemNumberTransfer->getSku()),
        );
    }

    /**
     * @param \Propel\Runtime\Collection\Collection<\Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumber> $customerItemNumberEntities
     */
    public function mapCustomerItemNumberEntitiesToCustomerItemNumberCollectionTransfer(
        Collection $customerItemNumberEntities,
        CustomerItemNumberCollectionTransfer $customerItemNumberCollectionTransfer,
    ): CustomerItemNumberCollectionTransfer {
        foreach ($customerItemNumberEntities as $customerItemNumberEntity) {
            $customerItemNumberCollectionTransfer->addCustomerItemNumber(
                $this->mapCustomerItemNumberEntityToCustomerItemNumberTransfer($customerItemNumberEntity, new CustomerItemNumberTransfer()),
            );
        }

        return $customerItemNumberCollectionTransfer;
    }
}
