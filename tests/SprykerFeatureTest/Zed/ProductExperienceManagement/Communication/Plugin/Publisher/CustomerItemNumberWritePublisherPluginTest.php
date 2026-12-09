<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\Publisher;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\EventEntityTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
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
 * @group CustomerItemNumberWritePublisherPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberWritePublisherPluginTest extends Unit
{
    protected const string ITEM_NUMBER = 'ABC-01';

    protected const string ITEM_NUMBER_UPDATED = 'abc-02/x';

    protected ProductExperienceManagementCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setupQueueAdapters();
    }

    public function testHandleBulkCreatesSearchRowWithDocumentAndOwnerFlag(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $productConcreteTransfer = $this->tester->getProductConcreteOfCustomerItemNumber($customerItemNumberTransfer);
        $ownerKey = $customerItemNumberTransfer->getOwnerKeyOrFail();

        // Act
        $this->createPlugin()->handleBulk(
            [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE,
        );

        // Assert
        $customerItemNumberSearchEntity = $this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertNotNull($customerItemNumberSearchEntity);
        $this->assertSame(
            sprintf('customer_item_number:' . ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_KEY_SUFFIX_PATTERN, $ownerKey, $productConcreteTransfer->getIdProductConcreteOrFail()),
            $customerItemNumberSearchEntity->getKey(),
        );
        $this->assertSame([
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER => $ownerKey . '|' . static::ITEM_NUMBER,
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER_COMPACT => $ownerKey . '|abc01',
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU => $productConcreteTransfer->getSkuOrFail(),
        ], $this->tester->getDocumentData($customerItemNumberSearchEntity->getData()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($ownerKey));
    }

    public function testHandleBulkUpdatesDocumentWithSameKeyAndDoesNotWriteExistingOwnerFlag(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $eventEntityTransfers = [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())];
        $plugin = $this->createPlugin();
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE);

        $searchEntityBefore = $this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $storageEntityBefore = $this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail());
        $this->assertNotNull($searchEntityBefore);
        $this->assertNotNull($storageEntityBefore);
        $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
            ->setItemNumber(static::ITEM_NUMBER_UPDATED)
            ->save();

        // Act
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE);

        // Assert
        $searchEntityAfter = $this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertNotNull($searchEntityAfter);
        $this->assertSame($searchEntityBefore->getIdCustomerItemNumberSearch(), $searchEntityAfter->getIdCustomerItemNumberSearch());
        $this->assertSame($searchEntityBefore->getKey(), $searchEntityAfter->getKey());
        $this->assertSame(
            $customerItemNumberTransfer->getOwnerKeyOrFail() . '|' . static::ITEM_NUMBER_UPDATED,
            $this->tester->getDocumentData($searchEntityAfter->getData())[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER],
        );

        $storageEntityAfter = $this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail());
        $this->assertNotNull($storageEntityAfter);
        $this->assertSame($storageEntityBefore->getIdCustomerItemNumberStorage(), $storageEntityAfter->getIdCustomerItemNumberStorage());
        $this->assertSame($storageEntityBefore->getData(), $storageEntityAfter->getData());
    }

    public function testHandleBulkSkipsIdOfDeletedCustomerItemNumber(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $idCustomerItemNumber = $customerItemNumberTransfer->getIdCustomerItemNumberOrFail();
        $this->tester->getCustomerItemNumberEntity($idCustomerItemNumber)->delete();

        // Act
        $this->createPlugin()->handleBulk(
            [(new EventEntityTransfer())->setId($idCustomerItemNumber)],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE,
        );

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($idCustomerItemNumber));
        $this->assertNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkReusesSearchRowOfDeletedMappingWithSameOwnerAndProduct(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $plugin = $this->createPlugin();
        $plugin->handleBulk(
            [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE,
        );
        $searchEntityBefore = $this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertNotNull($searchEntityBefore);

        // The delete event of the old mapping is not processed yet: the create event of the new mapping comes first.
        $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->delete();
        $recreatedCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumber(
            $customerItemNumberTransfer->toArray(),
        );

        // Act
        $plugin->handleBulk(
            [(new EventEntityTransfer())->setId($recreatedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())],
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE,
        );

        // Assert
        $searchEntityAfter = $this->tester->findCustomerItemNumberSearchEntity($recreatedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertNotNull($searchEntityAfter);
        $this->assertSame($searchEntityBefore->getKey(), $searchEntityAfter->getKey());
        $this->assertSame($searchEntityBefore->getIdCustomerItemNumberSearch(), $searchEntityAfter->getIdCustomerItemNumberSearch());
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
    }

    public function testHandleBulkDeletesTheSearchRowOfAnInactiveRowAndKeepsTheOwnerFlagWhileAnotherRowIsActive(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $activeCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfOwner($customerItemNumberTransfer, 'ACTIVE-2');
        $eventEntityTransfers = [
            (new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()),
            (new EventEntityTransfer())->setId($activeCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()),
        ];
        $plugin = $this->createPlugin();
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE);
        $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->setIsActive(false)->save();

        // Act
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE);

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberSearchEntity($activeCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkRemovesTheOwnerFlagWhenTheLastRowOfTheOwnerBecomesInactive(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $eventEntityTransfers = [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())];
        $plugin = $this->createPlugin();
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE);
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
        $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->setIsActive(false)->save();

        // Act
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE);

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkWritesTheSearchRowAgainWhenAnInactiveRowIsReactivated(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $eventEntityTransfers = [(new EventEntityTransfer())->setId($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())];
        $plugin = $this->createPlugin();
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $customerItemNumberEntity->setIsActive(false)->save();
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE);
        $customerItemNumberEntity->setIsActive(true)->save();

        // Act
        $plugin->handleBulk($eventEntityTransfers, ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE);

        // Assert
        $this->assertNotNull($this->tester->findCustomerItemNumberSearchEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testHandleBulkWritesSeparateDocumentsAndFlagsForTwoOwnersOfOneProduct(): void
    {
        // Arrange
        $firstCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(static::ITEM_NUMBER);
        $secondCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany(
            static::ITEM_NUMBER,
            $firstCustomerItemNumberTransfer->getIdProductConcreteOrFail(),
        );

        // Act
        $this->createPlugin()->handleBulk(
            [
                (new EventEntityTransfer())->setId($firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()),
                (new EventEntityTransfer())->setId($secondCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()),
            ],
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH,
        );

        // Assert
        $firstSearchEntity = $this->tester->findCustomerItemNumberSearchEntity($firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $secondSearchEntity = $this->tester->findCustomerItemNumberSearchEntity($secondCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertNotNull($firstSearchEntity);
        $this->assertNotNull($secondSearchEntity);
        $this->assertStringContainsString(':' . $firstCustomerItemNumberTransfer->getOwnerKeyOrFail() . ':', $firstSearchEntity->getKey());
        $this->assertStringContainsString(':' . $secondCustomerItemNumberTransfer->getOwnerKeyOrFail() . ':', $secondSearchEntity->getKey());
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($firstCustomerItemNumberTransfer->getOwnerKeyOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberStorageEntity($secondCustomerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    public function testGetSubscribedEventsReturnsCreateUpdateAndPublishEvents(): void
    {
        // Act
        $subscribedEvents = $this->createPlugin()->getSubscribedEvents();

        // Assert
        $this->assertEqualsCanonicalizing([
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE,
            ProductExperienceManagementConfig::ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE,
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH,
        ], $subscribedEvents);
    }

    protected function createPlugin(): CustomerItemNumberWritePublisherPlugin
    {
        $plugin = new CustomerItemNumberWritePublisherPlugin();
        $plugin->setFacade($this->tester->getFacade());

        return $plugin;
    }
}
