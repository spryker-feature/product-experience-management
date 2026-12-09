<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Controller;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\GatewayController;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Controller
 * @group GatewayControllerTest
 * Add your own group annotations below this line
 */
class GatewayControllerTest extends Unit
{
    protected ProductExperienceManagementCommunicationTester $tester;

    public function testSaveCustomerItemNumberCollectionActionReturnsTheResponseOfTheFacade(): void
    {
        // Arrange
        $customerItemNumberCollectionRequestTransfer = (new CustomerItemNumberCollectionRequestTransfer())
            ->setIdCompanyUser(1)
            ->addCustomerItemNumber((new CustomerItemNumberTransfer())->setIdProductConcrete(2)->setItemNumber('PDP-1'));
        $customerItemNumberCollectionResponseTransfer = new CustomerItemNumberCollectionResponseTransfer();

        $productExperienceManagementFacadeMock = $this->createMock(ProductExperienceManagementFacadeInterface::class);
        $productExperienceManagementFacadeMock->expects($this->once())
            ->method('saveCustomerItemNumberCollection')
            ->with($this->identicalTo($customerItemNumberCollectionRequestTransfer))
            ->willReturn($customerItemNumberCollectionResponseTransfer);

        $gatewayController = Stub::make(GatewayController::class, [
            'getFacade' => $productExperienceManagementFacadeMock,
        ]);

        // Act
        $actualResponseTransfer = $gatewayController->saveCustomerItemNumberCollectionAction($customerItemNumberCollectionRequestTransfer);

        // Assert
        $this->assertSame($customerItemNumberCollectionResponseTransfer, $actualResponseTransfer);
    }

    /**
     * The facade reads a request without a company user as a Back Office write, with no permission check and
     * with the owner taken from the ids of each item. A storefront request must therefore never reach it
     * without a company user, whatever owner ids its items carry.
     */
    public function testSaveCustomerItemNumberCollectionActionReturnsOwnerNotFoundForEveryItemAndDoesNotCallTheFacadeWithoutCompanyUser(): void
    {
        // Arrange
        $customerItemNumberCollectionRequestTransfer = (new CustomerItemNumberCollectionRequestTransfer())
            ->addCustomerItemNumber((new CustomerItemNumberTransfer())->setIdCompany(1)->setIdProductConcrete(2)->setItemNumber('FORGED-1'))
            ->addCustomerItemNumber((new CustomerItemNumberTransfer())->setIdCompany(1)->setIdProductConcrete(3)->setItemNumber('FORGED-2'));

        $productExperienceManagementFacadeMock = $this->createMock(ProductExperienceManagementFacadeInterface::class);
        $productExperienceManagementFacadeMock->expects($this->never())->method('saveCustomerItemNumberCollection');

        $gatewayController = Stub::make(GatewayController::class, [
            'getFacade' => $productExperienceManagementFacadeMock,
        ]);

        // Act
        $actualResponseTransfer = $gatewayController->saveCustomerItemNumberCollectionAction($customerItemNumberCollectionRequestTransfer);

        // Assert
        $errorMessagesByEntityIdentifier = [];

        foreach ($actualResponseTransfer->getErrors() as $errorTransfer) {
            $errorMessagesByEntityIdentifier[$errorTransfer->getEntityIdentifierOrFail()] = $errorTransfer->getMessageOrFail();
        }

        $this->assertSame(
            [
                '0' => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND,
                '1' => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND,
            ],
            $errorMessagesByEntityIdentifier,
        );
        $this->assertCount(0, $actualResponseTransfer->getCustomerItemNumbers());
    }
}
