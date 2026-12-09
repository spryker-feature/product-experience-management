<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher;

use Generated\Shared\Transfer\CustomerItemNumberSearchTransfer;
use Spryker\Zed\EventBehavior\Business\EventBehaviorFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;

class CustomerItemNumberSearchWriter implements CustomerItemNumberSearchWriterInterface
{
    public function __construct(
        protected readonly EventBehaviorFacadeInterface $eventBehaviorFacade,
        protected readonly ProductExperienceManagementRepositoryInterface $repository,
        protected readonly ProductExperienceManagementEntityManagerInterface $entityManager,
        protected readonly CustomerItemNumberSearchMapperInterface $customerItemNumberSearchMapper,
        protected readonly CustomerItemNumberOwnerFlagWriterInterface $customerItemNumberOwnerFlagWriter,
    ) {
    }

    /**
     * @param list<\Generated\Shared\Transfer\EventEntityTransfer> $eventEntityTransfers
     */
    public function writeCustomerItemNumberSearchCollectionByEvents(array $eventEntityTransfers): void
    {
        $customerItemNumberIds = array_values($this->eventBehaviorFacade->getEventTransferIds($eventEntityTransfers));

        if ($customerItemNumberIds === []) {
            return;
        }

        $customerItemNumberTransfers = $this->repository->getCustomerItemNumbersForSearchPublish($customerItemNumberIds);
        $customerItemNumberSearchTransfers = [];
        $inactiveCustomerItemNumberIds = [];
        $ownerKeys = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $ownerKeys[] = $customerItemNumberTransfer->getOwnerKeyOrFail();

            if (!$customerItemNumberTransfer->getIsActive()) {
                $inactiveCustomerItemNumberIds[] = $customerItemNumberTransfer->getIdCustomerItemNumberOrFail();

                continue;
            }

            $customerItemNumberSearchTransfers[] = $this->customerItemNumberSearchMapper
                ->mapCustomerItemNumberTransferToCustomerItemNumberSearchTransfer($customerItemNumberTransfer, new CustomerItemNumberSearchTransfer());
        }

        $this->entityManager->deleteCustomerItemNumberSearchesByCustomerItemNumberIds($inactiveCustomerItemNumberIds);
        $this->entityManager->saveCustomerItemNumberSearchCollection($customerItemNumberSearchTransfers);
        $this->customerItemNumberOwnerFlagWriter->refreshOwnerFlags($ownerKeys);
    }
}
