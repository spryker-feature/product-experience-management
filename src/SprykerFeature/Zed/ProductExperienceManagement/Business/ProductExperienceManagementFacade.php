<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface getEntityManager()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface getRepository()
 */
class ProductExperienceManagementFacade extends AbstractFacade implements ProductExperienceManagementFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<string>
     */
    public function getAvailableVisibilityTypes(): array
    {
        return $this->getFactory()
            ->getConfig()
            ->getAvailableVisibilityTypes();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
    ): CustomerItemNumberCollectionTransfer {
        return $this->getFactory()
            ->createCustomerItemNumberReader()
            ->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function deleteCustomerItemNumberCollection(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        return $this->getFactory()
            ->createCustomerItemNumberDeleter()
            ->deleteCustomerItemNumberCollection($customerItemNumberCollectionDeleteRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        return $this->getFactory()
            ->createCustomerItemNumberSaver()
            ->saveCustomerItemNumberCollection($customerItemNumberCollectionRequestTransfer);
    }
}
