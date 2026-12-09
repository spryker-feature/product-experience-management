<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Zed;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;

interface ProductExperienceManagementStubInterface
{
    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\GatewayController::saveCustomerItemNumberCollectionAction()
     */
    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\GatewayController::deleteCustomerItemNumberCollectionAction()
     */
    public function deleteCustomerItemNumberCollection(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;
}
