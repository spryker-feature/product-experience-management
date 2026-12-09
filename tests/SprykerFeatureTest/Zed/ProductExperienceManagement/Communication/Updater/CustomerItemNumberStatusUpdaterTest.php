<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Updater;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Spryker\Zed\User\Business\UserFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\CustomerItemNumberLastChangeExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReader;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Updater\CustomerItemNumberStatusUpdater;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Updater\CustomerItemNumberStatusUpdaterInterface;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Updater
 * @group CustomerItemNumberStatusUpdaterTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberStatusUpdaterTest extends Unit
{
    protected const string USER_FIRST_NAME = 'Admin';

    protected const string USER_LAST_NAME = 'Spryker';

    protected const string USER_NAME = 'Admin Spryker';

    protected const string USER_USERNAME = 'admin@spryker.com';

    protected const string OWNER_KEY_COMPANY_PATTERN = 'c%d';

    protected const string ITEM_NUMBER_PREFIX = 'CIN-STATUS-';

    protected const int ID_CUSTOMER_ITEM_NUMBER_UNKNOWN = 0;

    protected ProductExperienceManagementCommunicationTester $tester;

    /**
     * A status change is a change like any other, so it has to leave the Back Office user and the Back Office
     * source behind, or the list keeps crediting the import that first wrote the row.
     */
    public function testDeactivateRecordsTheBackOfficeAsTheSourceAndTheCurrentUserAsTheLastChange(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveActiveCustomerItemNumber(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
        );

        // Act
        $this->createStatusUpdater()->deactivate($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());

        // Assert
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity(
            $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
        );
        $this->assertSame(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
            $customerItemNumberEntity->getSource(),
        );
        $this->assertSame(static::USER_NAME, $customerItemNumberEntity->getUpdatedBy());
    }

    public function testDeactivateKeepsTheItemNumber(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveActiveCustomerItemNumber();

        // Act
        $this->createStatusUpdater()->deactivate($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());

        // Assert
        $this->assertSame(
            $customerItemNumberTransfer->getItemNumberOrFail(),
            $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->getItemNumber(),
        );
    }

    /**
     * An owner may hold the same number inactive on several products, so activating one of them has to be
     * refused while another product of that owner carries it actively.
     */
    public function testActivateIsRefusedWhenTheItemNumberIsActiveOnAnotherProductOfTheOwner(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveActiveCustomerItemNumber();
        $idCustomerItemNumber = $customerItemNumberTransfer->getIdCustomerItemNumberOrFail();
        $customerItemNumberStatusUpdater = $this->createStatusUpdater();
        $customerItemNumberStatusUpdater->deactivate($idCustomerItemNumber);

        $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $customerItemNumberTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $customerItemNumberTransfer->getOwnerKeyOrFail(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $customerItemNumberTransfer->getItemNumberOrFail(),
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);

        // Act
        $customerItemNumberCollectionResponseTransfer = $customerItemNumberStatusUpdater->activate($idCustomerItemNumber);

        // Assert
        $this->assertGreaterThan(0, count($customerItemNumberCollectionResponseTransfer->getErrors()));
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($idCustomerItemNumber)->getIsActive());
    }

    public function testAnUnknownItemNumberIsReportedAsNotFound(): void
    {
        // Act
        $customerItemNumberCollectionResponseTransfer = $this->createStatusUpdater()
            ->activate(static::ID_CUSTOMER_ITEM_NUMBER_UNKNOWN);

        // Assert
        $errorTransfers = $customerItemNumberCollectionResponseTransfer->getErrors();
        $this->assertCount(1, $errorTransfers);
        $this->assertSame(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND,
            $errorTransfers->getIterator()->current()->getMessage(),
        );
    }

    protected function haveActiveCustomerItemNumber(?string $source = null): CustomerItemNumberTransfer
    {
        $companyTransfer = $this->tester->haveCompanyWithKey();

        return $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(
                static::OWNER_KEY_COMPANY_PATTERN,
                $companyTransfer->getIdCompanyOrFail(),
            ),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => uniqid(static::ITEM_NUMBER_PREFIX, true),
            CustomerItemNumberTransfer::IS_ACTIVE => true,
            CustomerItemNumberTransfer::SOURCE => $source,
        ]);
    }

    /**
     * There is no signed-in Back Office user in a test, so the user facade is the one collaborator that is
     * stubbed. Everything below it is the real facade and the real database.
     */
    protected function createStatusUpdater(): CustomerItemNumberStatusUpdaterInterface
    {
        $userFacadeMock = $this->createMock(UserFacadeInterface::class);
        $userFacadeMock->method('getCurrentUser')->willReturn(
            (new UserTransfer())
                ->setFirstName(static::USER_FIRST_NAME)
                ->setLastName(static::USER_LAST_NAME)
                ->setUsername(static::USER_USERNAME),
        );

        return new CustomerItemNumberStatusUpdater(
            $this->tester->getFacade(),
            new CustomerItemNumberLastChangeExpander($userFacadeMock),
            new CustomerItemNumberReader($this->tester->getFacade()),
        );
    }
}
