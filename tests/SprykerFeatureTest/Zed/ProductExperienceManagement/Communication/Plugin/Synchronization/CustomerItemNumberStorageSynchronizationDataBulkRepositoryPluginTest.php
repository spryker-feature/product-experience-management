<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\Synchronization;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\SynchronizationDataTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Publisher\CustomerItemNumberWritePublisherPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Synchronization\CustomerItemNumberStorageSynchronizationDataBulkRepositoryPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Plugin
 * @group Synchronization
 * @group CustomerItemNumberStorageSynchronizationDataBulkRepositoryPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberStorageSynchronizationDataBulkRepositoryPluginTest extends Unit
{
    protected ProductExperienceManagementCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setupQueueAdapters();
    }

    public function testGetDataReturnsOwnerFlagsOfOwnersOfGivenCustomerItemNumberIds(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-01');
        $otherCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-01');
        $this->publish($customerItemNumberTransfer->getIdCustomerItemNumberOrFail(), $otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());

        // Act
        $synchronizationDataTransfers = $this->createPlugin()->getData(0, 100, [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()]);

        // Assert
        $this->assertCount(1, $synchronizationDataTransfers);
        $this->assertSame('customer_item_number:' . $customerItemNumberTransfer->getOwnerKeyOrFail(), $synchronizationDataTransfers[0]->getKey());
        $this->assertIsArray($synchronizationDataTransfers[0]->getData());
    }

    public function testGetDataWithoutIdsReturnsAllOwnerFlags(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-01');
        $this->publish($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());

        // Act
        $keys = array_map(
            static fn (SynchronizationDataTransfer $synchronizationDataTransfer): ?string => $synchronizationDataTransfer->getKey(),
            $this->createPlugin()->getData(0, 100000),
        );

        // Assert
        $this->assertContains('customer_item_number:' . $customerItemNumberTransfer->getOwnerKeyOrFail(), $keys);
    }

    public function testGetDataReturnsNothingForIdsOfDeletedCustomerItemNumbers(): void
    {
        // Act
        $synchronizationDataTransfers = $this->createPlugin()->getData(0, 100, [100000000]);

        // Assert
        $this->assertSame([], $synchronizationDataTransfers);
    }

    public function testPluginReturnsStoreLessStorageConfiguration(): void
    {
        // Arrange
        $plugin = $this->createPlugin();

        // Act & Assert
        $this->assertFalse($plugin->hasStore());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_RESOURCE_NAME, $plugin->getResourceName());
        $this->assertSame([], $plugin->getParams());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SYNC_STORAGE_QUEUE, $plugin->getQueueName());
        $this->assertSame('synchronizationPool', $plugin->getSynchronizationQueuePoolName());
    }

    protected function publish(int ...$customerItemNumberIds): void
    {
        $plugin = new CustomerItemNumberWritePublisherPlugin();
        $plugin->setFacade($this->tester->getFacade());
        $plugin->handleBulk(
            array_map(static fn (int $id): EventEntityTransfer => (new EventEntityTransfer())->setId($id), $customerItemNumberIds),
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH,
        );
    }

    protected function createPlugin(): CustomerItemNumberStorageSynchronizationDataBulkRepositoryPlugin
    {
        $plugin = new CustomerItemNumberStorageSynchronizationDataBulkRepositoryPlugin();
        $plugin->setFacade($this->tester->getFacade());

        return $plugin;
    }
}
