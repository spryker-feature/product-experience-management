<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher;

use Spryker\Zed\EventBehavior\Business\EventBehaviorFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;

class CustomerItemNumberSearchDeleter implements CustomerItemNumberSearchDeleterInterface
{
    /**
     * @uses \Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberTableMap::COL_OWNER_KEY
     */
    protected const string COL_OWNER_KEY = 'spy_customer_item_number.owner_key';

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
    public function deleteCustomerItemNumberSearchCollectionByEvents(array $eventEntityTransfers): void
    {
        $customerItemNumberIds = array_values($this->eventBehaviorFacade->getEventTransferIds($eventEntityTransfers));

        if ($customerItemNumberIds === []) {
            return;
        }

        $ownerKeys = $this->eventBehaviorFacade->getEventTransfersAdditionalValues($eventEntityTransfers, static::COL_OWNER_KEY);

        foreach ($this->repository->getCustomerItemNumberSearchesByCustomerItemNumberIds($customerItemNumberIds) as $customerItemNumberSearchTransfer) {
            $ownerKey = $this->customerItemNumberSearchMapper->findOwnerKeyInSearchData($customerItemNumberSearchTransfer->getData());

            if ($ownerKey !== null) {
                $ownerKeys[] = $ownerKey;
            }
        }

        $this->entityManager->deleteCustomerItemNumberSearchesByCustomerItemNumberIds($customerItemNumberIds);
        $this->customerItemNumberOwnerFlagWriter->refreshOwnerFlags(array_values(array_filter($ownerKeys, 'is_string')));
    }
}
