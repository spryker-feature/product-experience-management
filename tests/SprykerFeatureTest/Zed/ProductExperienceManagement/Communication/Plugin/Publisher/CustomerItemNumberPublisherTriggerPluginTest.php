<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\Publisher;

use Codeception\Test\Unit;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Publisher\CustomerItemNumberPublisherTriggerPlugin;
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
 * @group CustomerItemNumberPublisherTriggerPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberPublisherTriggerPluginTest extends Unit
{
    protected const string ID_COLUMN_NAME = 'id_customer_item_number';

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testGetDataReturnsCustomerItemNumbersWithIdColumnInModifiedData(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberOfNewCompany('ABC-01');
        $plugin = $this->createPlugin();

        // Act
        $ids = [];
        $offset = 0;

        do {
            $transfers = $plugin->getData($offset, 500);
            $offset += 500;

            foreach ($transfers as $transfer) {
                $ids[] = $transfer->modifiedToArray()[static::ID_COLUMN_NAME];
            }
        } while ($transfers !== []);

        // Assert
        $this->assertContains($customerItemNumberTransfer->getIdCustomerItemNumberOrFail(), $ids);
        $this->assertSame($ids, array_values(array_unique($ids)), 'Pages must not overlap.');
    }

    public function testGetDataReturnsEmptyArrayForOffsetBehindTheLastRow(): void
    {
        // Act
        $transfers = $this->createPlugin()->getData(100000000, 10);

        // Assert
        $this->assertSame([], $transfers);
    }

    public function testGetResourceNameEventNameAndIdColumnName(): void
    {
        // Arrange
        $plugin = $this->createPlugin();

        // Act & Assert
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_RESOURCE_NAME, $plugin->getResourceName());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH, $plugin->getEventName());
        $this->assertSame('spy_customer_item_number.id_customer_item_number', $plugin->getIdColumnName());
    }

    protected function createPlugin(): CustomerItemNumberPublisherTriggerPlugin
    {
        $plugin = new CustomerItemNumberPublisherTriggerPlugin();
        $plugin->setFacade($this->tester->getFacade());

        return $plugin;
    }
}
