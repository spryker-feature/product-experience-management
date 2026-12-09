<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\Synchronization;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\EventEntityTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Publisher\CustomerItemNumberWritePublisherPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Synchronization\CustomerItemNumberSearchSynchronizationDataBulkRepositoryPlugin;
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
 * @group CustomerItemNumberSearchSynchronizationDataBulkRepositoryPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberSearchSynchronizationDataBulkRepositoryPluginTest extends Unit
{
    protected ProductExperienceManagementCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setupQueueAdapters();
    }

    public function testGetDataReturnsSearchDocumentsOfGivenCustomerItemNumberIdsWithDecodedData(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-01');
        $otherCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-02');
        $this->publish($customerItemNumberTransfer->getIdCustomerItemNumberOrFail(), $otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $searchEntity = $this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertNotNull($searchEntity);

        // Act
        $synchronizationDataTransfers = $this->createPlugin()->getData(0, 100, [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()]);

        // Assert
        $this->assertCount(1, $synchronizationDataTransfers);
        $this->assertSame($searchEntity->getKey(), $synchronizationDataTransfers[0]->getKey());
        $this->assertIsArray($synchronizationDataTransfers[0]->getData());
        $this->assertSame(
            $customerItemNumberTransfer->getOwnerKeyOrFail() . '|ABC-01',
            $synchronizationDataTransfers[0]->getData()[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER],
        );
    }

    public function testGetDataPaginatesWithOffsetAndLimit(): void
    {
        // Arrange
        $firstCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-01');
        $secondCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfOwner($firstCustomerItemNumberTransfer, 'ABC-02');
        $customerItemNumberIds = [$firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(), $secondCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()];
        $this->publish(...$customerItemNumberIds);
        $plugin = $this->createPlugin();

        // Act
        $firstPage = $plugin->getData(0, 1, $customerItemNumberIds);
        $secondPage = $plugin->getData(1, 1, $customerItemNumberIds);

        // Assert
        $this->assertCount(1, $firstPage);
        $this->assertCount(1, $secondPage);
        $this->assertNotSame($firstPage[0]->getKey(), $secondPage[0]->getKey());
    }

    public function testPluginReturnsStoreLessSearchConfiguration(): void
    {
        // Arrange
        $plugin = $this->createPlugin();

        // Act & Assert
        $this->assertFalse($plugin->hasStore());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_RESOURCE_NAME, $plugin->getResourceName());
        $this->assertSame(['type' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER], $plugin->getParams());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SYNC_SEARCH_QUEUE, $plugin->getQueueName());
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

    protected function createPlugin(): CustomerItemNumberSearchSynchronizationDataBulkRepositoryPlugin
    {
        $plugin = new CustomerItemNumberSearchSynchronizationDataBulkRepositoryPlugin();
        $plugin->setFacade($this->tester->getFacade());

        return $plugin;
    }
}
