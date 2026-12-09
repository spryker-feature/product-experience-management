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
 * @group DeleteCustomerItemNumberCollectionByProductConcreteIdsTest
 * Add your own group annotations below this line
 */
class DeleteCustomerItemNumberCollectionByProductConcreteIdsTest extends Unit
{
    protected const string LOCALE_NAME = 'en_US';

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

    public function testDeleteByProductConcreteIdsDeactivatesTheCustomerItemNumberOfTheOwner(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OWN-1');
        $otherCustomerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OWN-2');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$customerItemNumberTransfer->getIdProductConcreteOrFail()]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame(
            [$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()],
            array_map(
                static fn (CustomerItemNumberTransfer $deletedCustomerItemNumberTransfer): ?int => $deletedCustomerItemNumberTransfer->getIdCustomerItemNumber(),
                $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->getArrayCopy(),
            ),
        );
        $this->assertSame(
            [$otherCustomerItemNumberTransfer->getIdProductConcreteOrFail() => 'OWN-2'],
            $this->tester->getActiveItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()),
        );
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    public function testDeleteByProductConcreteIdsSucceedsAndDeletesNothingForAProductWithoutCustomerItemNumber(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OWN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$this->tester->haveProduct()->getIdProductConcreteOrFail()]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers());
        $this->assertSame(
            [$customerItemNumberTransfer->getIdProductConcreteOrFail() => 'OWN-1'],
            $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()),
        );
    }

    public function testDeleteByProductConcreteIdsReturnsAccessDeniedWithTheIndexOfTheProductWithoutPermission(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(false);
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OWN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [
                $this->tester->haveProduct()->getIdProductConcreteOrFail(),
                $customerItemNumberTransfer->getIdProductConcreteOrFail(),
            ]),
        );

        // Assert
        $this->assertSame(
            ['1' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(
            [$customerItemNumberTransfer->getIdProductConcreteOrFail() => 'OWN-1'],
            $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()),
        );
    }

    public function testDeleteByProductConcreteIdsReturnsOwnerNotFoundForEachProductWithoutCompanyUser(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OWN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())->setProductConcreteIds([
                $customerItemNumberTransfer->getIdProductConcreteOrFail(),
                $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            ]),
        );

        // Assert
        $errorOwnerNotFound = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND;
        $this->assertSame(
            ['0' => $errorOwnerNotFound, '1' => $errorOwnerNotFound],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    public function testDeleteByProductConcreteIdsReturnsOwnerNotFoundForAMissingOrInactiveCompanyUser(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OWN-1');
        $inactiveCompanyUserTransfer = $this->haveCompanyUser(true, false);
        $productConcreteIds = [$customerItemNumberTransfer->getIdProductConcreteOrFail()];

        // Act
        $inactiveCompanyUserResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($inactiveCompanyUserTransfer, $productConcreteIds),
        );
        $missingCompanyUserResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())->setIdCompanyUser(999999999)->setProductConcreteIds($productConcreteIds),
        );

        // Assert
        $errorOwnerNotFound = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND;
        $this->assertSame(['0' => $errorOwnerNotFound], $this->tester->getErrorMessagesIndexedByEntityIdentifier($inactiveCompanyUserResponseTransfer));
        $this->assertSame(['0' => $errorOwnerNotFound], $this->tester->getErrorMessagesIndexedByEntityIdentifier($missingCompanyUserResponseTransfer));
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    public function testDeleteByProductConcreteIdsDoesNotDeleteTheCustomerItemNumberOfAnotherOwner(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $otherCompanyTransfer = $this->tester->haveCompany();
        $otherCustomerItemNumberTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->tester->createCompanyCustomerItemNumber($otherCompanyTransfer->getIdCompanyOrFail(), $idProductConcrete, 'OTHER-1'),
            ]),
        )->getCustomerItemNumbers()->offsetGet(0);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            $this->createDeleteRequest($companyUserTransfer, [$idProductConcrete]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame('OTHER-1', $this->tester->getCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
    }

    /**
     * @param list<int> $productConcreteIds
     */
    protected function createDeleteRequest(
        CompanyUserTransfer $companyUserTransfer,
        array $productConcreteIds
    ): CustomerItemNumberCollectionDeleteRequestTransfer {
        return (new CustomerItemNumberCollectionDeleteRequestTransfer())
            ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail())
            ->setProductConcreteIds($productConcreteIds);
    }

    protected function haveOwnCustomerItemNumber(string $itemNumber): CustomerItemNumberTransfer
    {
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->tester->createCompanyCustomerItemNumber(
                    $this->companyTransfer->getIdCompanyOrFail(),
                    $this->tester->haveProduct()->getIdProductConcreteOrFail(),
                    $itemNumber,
                ),
            ]),
        );

        return $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->offsetGet(0);
    }

    protected function haveCompanyUser(bool $hasPermission, bool $isActive = true): CompanyUserTransfer
    {
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::IS_ACTIVE => $isActive,
        ]);

        $permissionCollectionTransfer = new PermissionCollectionTransfer();

        if ($hasPermission) {
            $permissionCollectionTransfer->addPermission($this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin()));
        }

        $companyRoleTransfer = $this->tester->haveCompanyRole([
            CompanyRoleTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyRoleTransfer::PERMISSION_COLLECTION => $permissionCollectionTransfer,
        ]);
        $companyUserTransfer->setCompanyRoleCollection((new CompanyRoleCollectionTransfer())->addRole($companyRoleTransfer));
        $this->tester->assignCompanyRolesToCompanyUser($companyUserTransfer);

        return $companyUserTransfer;
    }

    protected function getOwnerKey(): string
    {
        return sprintf('c%d', $this->companyTransfer->getIdCompanyOrFail());
    }
}
