<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractGatewayController;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 */
class GatewayController extends AbstractGatewayController
{
    public function saveCustomerItemNumberCollectionAction(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        // The facade reads a request without a company user as a Back Office write: no permission check, owner taken
        // from the ids of each item. The gateway is the storefront channel, so such a request must not reach it.
        if ($customerItemNumberCollectionRequestTransfer->getIdCompanyUser() === null) {
            return $this->createOwnerNotFoundResponse($customerItemNumberCollectionRequestTransfer);
        }

        return $this->getFacade()->saveCustomerItemNumberCollection($customerItemNumberCollectionRequestTransfer);
    }

    protected function createOwnerNotFoundResponse(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberCollectionResponseTransfer = new CustomerItemNumberCollectionResponseTransfer();
        $itemIndexes = array_keys($customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers()->getArrayCopy());

        foreach ($itemIndexes as $itemIndex) {
            $customerItemNumberCollectionResponseTransfer->addError(
                (new ErrorTransfer())
                    ->setEntityIdentifier((string)$itemIndex)
                    ->setMessage(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND),
            );
        }

        return $customerItemNumberCollectionResponseTransfer;
    }

    public function deleteCustomerItemNumberCollectionAction(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        return $this->getFacade()->deleteCustomerItemNumberCollection($customerItemNumberCollectionDeleteRequestTransfer);
    }
}
