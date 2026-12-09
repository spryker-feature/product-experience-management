<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Synchronization;

use Generated\Shared\Transfer\FilterTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\SynchronizationExtension\Dependency\Plugin\SynchronizationDataBulkRepositoryPluginInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface getRepository()
 */
class CustomerItemNumberSearchSynchronizationDataBulkRepositoryPlugin extends AbstractPlugin implements SynchronizationDataBulkRepositoryPluginInterface
{
    /**
     * @uses \Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberSearchTableMap::COL_ID_CUSTOMER_ITEM_NUMBER_SEARCH
     */
    protected const string COL_ID = 'spy_customer_item_number_search.id_customer_item_number_search';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getResourceName(): string
    {
        return ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_RESOURCE_NAME;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function hasStore(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     * - Returns the search documents of the customer item number IDs; all documents when no ID is given.
     *
     * @api
     *
     * @param array<int> $ids Customer item number IDs.
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getData(int $offset, int $limit, array $ids = []): array
    {
        $filterTransfer = (new FilterTransfer())
            ->setOrderBy(static::COL_ID)
            ->setOffset($offset)
            ->setLimit($limit);

        return $this->getRepository()->getCustomerItemNumberSearchSynchronizationDataTransfers($filterTransfer, array_values($ids));
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return array<string, string>
     */
    public function getParams(): array
    {
        return ['type' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER];
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getQueueName(): string
    {
        return ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SYNC_SEARCH_QUEUE;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getSynchronizationQueuePoolName(): ?string
    {
        return $this->getConfig()->getCustomerItemNumberSynchronizationPoolName();
    }
}
