<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\Permission;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyRoleCollectionTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use ReflectionClass;
use Spryker\Zed\CompanyRole\Communication\Plugin\PermissionStoragePlugin;
use Spryker\Zed\Permission\PermissionDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\Plugin\Permission\ManageCustomerItemNumbersPermissionPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Permission
 * @group ManageCustomerItemNumbersPermissionPluginTest
 * Add your own group annotations below this line
 */
class ManageCustomerItemNumbersPermissionPluginTest extends Unit
{
    protected const string LOCALE_NAME = 'en_US';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testGetKeyReturnsTheKeyConstantThatEqualsTheShortClassName(): void
    {
        // Act
        $key = (new ManageCustomerItemNumbersPermissionPlugin())->getKey();

        // Assert
        $this->assertSame(ManageCustomerItemNumbersPermissionPlugin::KEY, $key);
        $this->assertSame((new ReflectionClass(ManageCustomerItemNumbersPermissionPlugin::class))->getShortName(), $key);
    }

    /**
     * The permission facade returns true for an unknown key, so the false result for the user without the permission
     * proves that the registered plugin is found.
     */
    public function testPermissionFacadeCanGrantsThePermissionOnlyToACompanyUserWhoseRoleHasIt(): void
    {
        // Arrange
        $this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin());
        $this->tester->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION_STORAGE, [new PermissionStoragePlugin()]);
        $companyTransfer = $this->tester->haveCompany();
        $permittedCompanyUserTransfer = $this->haveCompanyUserWithRole($companyTransfer, true);
        $notPermittedCompanyUserTransfer = $this->haveCompanyUserWithRole($companyTransfer, false);
        $permissionFacade = $this->tester->getLocator()->permission()->facade();

        // Act
        $isPermittedUserAllowed = $permissionFacade->can(ManageCustomerItemNumbersPermissionPlugin::KEY, $permittedCompanyUserTransfer->getIdCompanyUserOrFail());
        $isNotPermittedUserAllowed = $permissionFacade->can(ManageCustomerItemNumbersPermissionPlugin::KEY, $notPermittedCompanyUserTransfer->getIdCompanyUserOrFail());

        // Assert
        $this->assertTrue($isPermittedUserAllowed);
        $this->assertFalse($isNotPermittedUserAllowed);
    }

    protected function haveCompanyUserWithRole(CompanyTransfer $companyTransfer, bool $hasPermission): CompanyUserTransfer
    {
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
        ]);

        $permissionCollectionTransfer = new PermissionCollectionTransfer();

        if ($hasPermission) {
            $permissionCollectionTransfer->addPermission($this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin()));
        }

        $companyRoleTransfer = $this->tester->haveCompanyRole([
            CompanyRoleTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyRoleTransfer::PERMISSION_COLLECTION => $permissionCollectionTransfer,
        ]);
        $companyUserTransfer->setCompanyRoleCollection((new CompanyRoleCollectionTransfer())->addRole($companyRoleTransfer));
        $this->tester->assignCompanyRolesToCompanyUser($companyUserTransfer);

        return $companyUserTransfer;
    }
}
