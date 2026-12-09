<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\Facade\CustomerItemNumber;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyRoleCollectionTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use Spryker\Zed\CompanyRole\Communication\Plugin\PermissionStoragePlugin;
use Spryker\Zed\Permission\PermissionDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\Plugin\Permission\ManageCustomerItemNumbersPermissionPlugin;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Facade
 * @group CustomerItemNumber
 * @group DeleteCustomerItemNumberCollectionTest
 * Add your own group annotations below this line
 */
class DeleteCustomerItemNumberCollectionTest extends Unit
{
    protected const string LOCALE_NAME = 'en_US';

    protected const string ERROR_NOT_FOUND = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND;

    protected const string ERROR_OWNER_NOT_FOUND = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND;

    protected ProductExperienceManagementBusinessTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected CompanyBusinessUnitTransfer $companyBusinessUnitTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin());
        $this->tester->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION_STORAGE, [new PermissionStoragePlugin()]);
        $this->companyTransfer = $this->tester->haveCompany();
        $this->companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer);
    }

    public function testDeleteCustomerItemNumberCollectionDeactivatesTheCustomerItemNumbersAndReturnsThem(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser();
        $firstCustomerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');
        $secondCustomerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-2');
        $keptCustomerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-3');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [
                $firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                $secondCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            ]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertCount(2, $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers());
        $this->assertSame('ACME-1', $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($firstCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($secondCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
        $this->assertTrue($this->tester->getCustomerItemNumberEntity($keptCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    public function testDeleteCustomerItemNumberCollectionKeepsTheItemNumberOfTheDeactivatedRow(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser();
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');

        // Act
        $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()]),
        );

        // Assert
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertSame('ACME-1', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT, $customerItemNumberEntity->getSource());
    }

    public function testDeleteCustomerItemNumberCollectionReturnsNotFoundWithTheIndexAndChangesNothingWhenTransactional(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser();
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail(), 999999999], true),
        );

        // Assert
        $this->assertSame(['1' => static::ERROR_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertTrue($this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    public function testDeleteCustomerItemNumberCollectionDeactivatesTheFoundCustomerItemNumbersWhenNotTransactional(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser();
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [999999999, $customerItemNumberTransfer->getIdCustomerItemNumberOrFail()], false),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    public function testDeleteCustomerItemNumberCollectionReturnsOwnerNotFoundWithoutACompanyUser(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())
                ->setCustomerItemNumberIds([$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()]),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertTrue($this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    public function testDeleteCustomerItemNumberCollectionDoesNotDeactivateACustomerItemNumberOfAnotherLevel(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser();
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()], false),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertTrue($this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    public function testDeleteCustomerItemNumberCollectionReturnsOwnerNotFoundForAnUnknownLevel(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser();
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber('ACME-1');
        $this->tester->mockCustomerItemNumberOwnerLevel('unknown_level');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()], false),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertTrue($this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    /**
     * @param list<int> $customerItemNumberIds
     */
    protected function createDeleteRequest(
        CompanyUserTransfer $companyUserTransfer,
        array $customerItemNumberIds,
        ?bool $isTransactional = null,
    ): CustomerItemNumberCollectionDeleteRequestTransfer {
        return (new CustomerItemNumberCollectionDeleteRequestTransfer())
            ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail())
            ->setCustomerItemNumberIds($customerItemNumberIds)
            ->setIsTransactional($isTransactional);
    }

    protected function haveCompanyCustomerItemNumber(string $itemNumber): CustomerItemNumberTransfer
    {
        return $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d', $this->companyTransfer->getIdCompanyOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    protected function haveCompanyUser(): CompanyUserTransfer
    {
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ]);

        $companyRoleTransfer = $this->tester->haveCompanyRole([
            CompanyRoleTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyRoleTransfer::PERMISSION_COLLECTION => (new PermissionCollectionTransfer())->addPermission(
                $this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin()),
            ),
        ]);
        $companyUserTransfer->setCompanyRoleCollection((new CompanyRoleCollectionTransfer())->addRole($companyRoleTransfer));
        $this->tester->assignCompanyRolesToCompanyUser($companyUserTransfer);

        return $companyUserTransfer;
    }
}
