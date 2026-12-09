<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerFeature\Client\ProductExperienceManagement;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\ProductAttributeStorageCollectionTransfer;
use Generated\Shared\Transfer\ProductAttributeStorageCriteriaTransfer;
use Spryker\Client\Kernel\AbstractClient;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class ProductExperienceManagementClient extends AbstractClient implements ProductExperienceManagementClientInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getProductAttributeStorageCollection(
        ProductAttributeStorageCriteriaTransfer $productAttributeStorageCriteriaTransfer,
    ): ProductAttributeStorageCollectionTransfer {
        return $this->getFactory()
            ->createProductAttributeStorageReader()
            ->getProductAttributeStorageCollection($productAttributeStorageCriteriaTransfer);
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
    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        return $this->getFactory()
            ->createProductExperienceManagementStub()
            ->saveCustomerItemNumberCollection($customerItemNumberCollectionRequestTransfer);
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
            ->createProductExperienceManagementStub()
            ->deleteCustomerItemNumberCollection($customerItemNumberCollectionDeleteRequestTransfer);
    }
}
