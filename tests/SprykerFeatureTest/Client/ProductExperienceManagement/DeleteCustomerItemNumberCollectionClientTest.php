<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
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
 * @group DeleteCustomerItemNumberCollectionClientTest
 * Add your own group annotations below this line
 */
class DeleteCustomerItemNumberCollectionClientTest extends Unit
{
    protected const string URL_DELETE_CUSTOMER_ITEM_NUMBER_COLLECTION = '/product-experience-management/gateway/delete-customer-item-number-collection';

    protected ProductExperienceManagementClientTester $tester;

    public function testDeleteCustomerItemNumberCollectionByProductConcreteIdsSendsTheRequestToZedInOneCall(): void
    {
        // Arrange
        $customerItemNumberCollectionDeleteRequestTransfer = (new CustomerItemNumberCollectionDeleteRequestTransfer())
            ->setIdCompanyUser(1)
            ->setProductConcreteIds([2]);
        $customerItemNumberCollectionResponseTransfer = (new CustomerItemNumberCollectionResponseTransfer())
            ->addCustomerItemNumber((new CustomerItemNumberTransfer())->setItemNumber('PDP-1'));

        $zedRequestClientMock = $this->createMock(ZedRequestClientInterface::class);
        $zedRequestClientMock->expects($this->once())
            ->method('call')
            ->with(static::URL_DELETE_CUSTOMER_ITEM_NUMBER_COLLECTION, $this->identicalTo($customerItemNumberCollectionDeleteRequestTransfer))
            ->willReturn($customerItemNumberCollectionResponseTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_ZED_REQUEST, $zedRequestClientMock);

        // Act
        $actualResponseTransfer = $this->tester->getClient()->deleteCustomerItemNumberCollection($customerItemNumberCollectionDeleteRequestTransfer);

        // Assert
        $this->assertSame($customerItemNumberCollectionResponseTransfer, $actualResponseTransfer);
    }
}
