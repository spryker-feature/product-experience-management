<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Publisher;

use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\PublisherExtension\Dependency\Plugin\PublisherTriggerPluginInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory getBusinessFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface getRepository()
 */
class CustomerItemNumberPublisherTriggerPlugin extends AbstractPlugin implements PublisherTriggerPluginInterface
{
    /**
     * @uses \Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberTableMap::COL_ID_CUSTOMER_ITEM_NUMBER
     */
    protected const string COL_ID_CUSTOMER_ITEM_NUMBER = 'spy_customer_item_number.id_customer_item_number';

    /**
     * {@inheritDoc}
     * - Returns the customer item numbers of all owner levels by offset and limit, ordered by ID, with only `idCustomerItemNumber` set.
     * - Reads only the IDs: no product join and no row count per chunk.
     *
     * @api
     *
     * @return list<\Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function getData(int $offset, int $limit): array
    {
        return $this->getRepository()->getCustomerItemNumbersForPublishTrigger($offset, $limit);
    }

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
    public function getEventName(): string
    {
        return ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getIdColumnName(): ?string
    {
        return static::COL_ID_CUSTOMER_ITEM_NUMBER;
    }
}
