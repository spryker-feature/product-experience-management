<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\Publisher;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\EventEntityTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Publisher\CustomerItemNumberDeletePublisherPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Publisher\CustomerItemNumberWritePublisherPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Plugin
 * @group Publisher
 * @group CustomerItemNumberDeletePublisherPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberDeletePublisherPluginTest extends Unit
{
    protected const string ITEM_NUMBER_FIRST = 'ABC-01';

    protected const string ITEM_NUMBER_SECOND = 'ABC-02';

    /**
     * @uses \Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberTableMap::COL_OWNER_KEY
     */
    protected const string COL_OWNER_KEY = 'spy_customer_item_number.owner_key';

    protected ProductExperienceManagementCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setupQueueAdapters();
    }

    public function testHandleBulkDeletesSearchRowAndKeepsOwnerFlagWhileOwnerHasCustomerItemNumbers(): void
    {
        // Arrange
        $firstCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER_FIRST);
        $secondCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfOwner($firstCustomerItemNumberTransfer, static::ITEM_NUMBER_SECOND);
        $this->publish($firstCustomerItemNumberTransfer, $secondCustomerItemNumberTransfer);
        $this->tester->getCustomerItemNumberEntity($firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->delete();

        // Act
        $this->createPlugin()->handleBulk(
            [$this->createDeleteEventEntityTransfer($firstCustomerItemNumberTransfer)],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE,
        );

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberSearchEntity($secondCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($firstCustomerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkDeletesOwnerFlagWhenOwnerLosesLastCustomerItemNumber(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER_FIRST);
        $otherOwnerCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER_FIRST);
        $this->publish($customerItemNumberTransfer, $otherOwnerCustomerItemNumberTransfer);
        $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->delete();

        // Act
        $this->createPlugin()->handleBulk(
            [$this->createDeleteEventEntityTransfer($customerItemNumberTransfer)],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE,
        );

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($otherOwnerCustomerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkTakesOwnerKeyFromSearchRowWhenEventHasNoAdditionalValues(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER_FIRST);
        $this->publish($customerItemNumberTransfer);
        $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->delete();

        // Act
        $this->createPlugin()->handleBulk(
            [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE,
        );

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkDeletesOwnerFlagOfUnpublishedLastCustomerItemNumberByEventOwnerKey(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER_FIRST);
        $this->publish($customerItemNumberTransfer);
        $idCustomerItemNumber = $customerItemNumberTransfer->getIdCustomerItemNumberOrFail();
        $this->tester->deleteCustomerItemNumberSearchEntities($idCustomerItemNumber);
        $this->tester->getCustomerItemNumberEntity($idCustomerItemNumber)->delete();

        // Act
        $this->createPlugin()->handleBulk(
            [$this->createDeleteEventEntityTransfer($customerItemNumberTransfer)],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE,
        );

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkIgnoresUnknownId(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER_FIRST);
        $this->publish($customerItemNumberTransfer);

        // Act
        $this->createPlugin()->handleBulk(
            [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail() + 1000000)],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE,
        );

        // Assert
        $this->assertNotNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testGetSubscribedEventsReturnsDeleteEvent(): void
    {
        // Act
        $subscribedEvents = $this->createPlugin()->getSubscribedEvents();

        // Assert
        $this->assertSame([ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE], $subscribedEvents);
    }

    protected function publish(CustomerItemNumberTransfer ...$customerItemNumberTransfers): void
    {
        $eventEntityTransfers = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $eventEntityTransfers[] = (new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        }

        $plugin = new CustomerItemNumberWritePublisherPlugin();
        $plugin->setFacade($this->tester->getFacade());
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE);
    }

    protected function createDeleteEventEntityTransfer(CustomerItemNumberTransfer $customerItemNumberTransfer): EventEntityTransfer
    {
        return (new EventEntityTransfer())
            ->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
            ->setAdditionalValues([static::COL_OWNER_KEY => $customerItemNumberTransfer->getOwnerKeyOrFail()]);
    }

    protected function createPlugin(): CustomerItemNumberDeletePublisherPlugin
    {
        $plugin = new CustomerItemNumberDeletePublisherPlugin();
        $plugin->setFacade($this->tester->getFacade());

        return $plugin;
    }
}
