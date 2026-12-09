<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Service\ProductExperienceManagement;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Spryker\Service\Kernel\AbstractService;

/**
 * @method \SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceFactory getFactory()
 */
class ProductExperienceManagementService extends AbstractService implements ProductExperienceManagementServiceInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function buildCustomerItemNumberOwner(
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
    ): CustomerItemNumberOwnerTransfer {
        return $this->getFactory()
            ->createCustomerItemNumberOwnerBuilder()
            ->buildCustomerItemNumberOwner($customerItemNumberOwnerTransfer);
    }
}
