<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Updater;

use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\CustomerItemNumberLastChangeExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReaderInterface;

class CustomerItemNumberStatusUpdater implements CustomerItemNumberStatusUpdaterInterface
{
    public function __construct(
        protected ProductExperienceManagementFacadeInterface $productExperienceManagementFacade,
        protected CustomerItemNumberLastChangeExpanderInterface $customerItemNumberLastChangeExpander,
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
    ) {
    }

    public function activate(int $idCustomerItemNumber): CustomerItemNumberCollectionResponseTransfer
    {
        return $this->updateStatus($idCustomerItemNumber, true);
    }

    public function deactivate(int $idCustomerItemNumber): CustomerItemNumberCollectionResponseTransfer
    {
        return $this->updateStatus($idCustomerItemNumber, false);
    }

    protected function updateStatus(int $idCustomerItemNumber, bool $isActive): CustomerItemNumberCollectionResponseTransfer
    {
        $customerItemNumberTransfer = $this->customerItemNumberReader->findCustomerItemNumber($idCustomerItemNumber);

        if ($customerItemNumberTransfer === null) {
            return (new CustomerItemNumberCollectionResponseTransfer())
            ->addError(
                (new ErrorTransfer())->setMessage(
                    SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND,
                ),
            );
        }

        return $this->update($customerItemNumberTransfer->setIsActive($isActive));
    }

    public function update(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberCollectionResponseTransfer
    {
        return $this->productExperienceManagementFacade->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())
                ->addCustomerItemNumber($this->customerItemNumberLastChangeExpander->expand($customerItemNumberTransfer))
                ->setIsTransactional(true),
        );
    }
}
