<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group ProductExperienceManagement
 * @group SaveCustomerItemNumberCollectionClientTest
 * Add your own group annotations below this line
 */
class SaveCustomerItemNumberCollectionClientTest extends Unit
{
    protected const string URL_SAVE_CUSTOMER_ITEM_NUMBER_COLLECTION = '/product-experience-management/gateway/save-customer-item-number-collection';

    protected ProductExperienceManagementClientTester $tester;

    public function testSaveCustomerItemNumberCollectionSendsTheRequestToZedInOneCall(): void
    {
        // Arrange
        $customerItemNumberCollectionRequestTransfer = (new CustomerItemNumberCollectionRequestTransfer())
            ->setIdCompanyUser(1)
            ->addCustomerItemNumber((new CustomerItemNumberTransfer())->setIdProductConcrete(2)->setItemNumber('PDP-1'));
        $customerItemNumberCollectionResponseTransfer = (new CustomerItemNumberCollectionResponseTransfer())
            ->addCustomerItemNumber((new CustomerItemNumberTransfer())->setItemNumber('PDP-1'));

        $zedRequestClientMock = $this->createMock(ZedRequestClientInterface::class);
        $zedRequestClientMock->expects($this->once())
            ->method('call')
            ->with(static::URL_SAVE_CUSTOMER_ITEM_NUMBER_COLLECTION, $this->identicalTo($customerItemNumberCollectionRequestTransfer))
            ->willReturn($customerItemNumberCollectionResponseTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_ZED_REQUEST, $zedRequestClientMock);

        // Act
        $actualResponseTransfer = $this->tester->getClient()->saveCustomerItemNumberCollection($customerItemNumberCollectionRequestTransfer);

        // Assert
        $this->assertSame($customerItemNumberCollectionResponseTransfer, $actualResponseTransfer);
    }
}
