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
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use Spryker\Zed\CompanyRole\Communication\Plugin\PermissionStoragePlugin;
use Spryker\Zed\Permission\PermissionDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\Plugin\Permission\ManageCustomerItemNumbersPermissionPlugin;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Storefront path: the request names a company user. The permission plugin is registered and the company role storage
 * is the real one, so `can()` reads the role of the company user.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Facade
 * @group CustomerItemNumber
 * @group CompanyUserCustomerItemNumberAccessTest
 * Add your own group annotations below this line
 */
class CompanyUserCustomerItemNumberAccessTest extends Unit
{
    protected const string ERROR_ACCESS_DENIED = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED;

    protected const string ERROR_NOT_FOUND = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND;

    protected const string ERROR_OWNER_NOT_FOUND = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND;

    protected const string LOCALE_NAME = 'en_US';

    protected ProductExperienceManagementBusinessTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected CompanyBusinessUnitTransfer $companyBusinessUnitTransfer;

    protected CompanyTransfer $otherCompanyTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin());
        $this->tester->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION_STORAGE, [new PermissionStoragePlugin()]);
        $this->companyTransfer = $this->tester->haveCompany();
        $this->companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer);
        $this->otherCompanyTransfer = $this->tester->haveCompany();
    }

    public function testCreateReturnsAccessDeniedForEachItemWhenTheCompanyUserHasNoPermission(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(false);
        $customerItemNumberTransfers = [
            $this->tester->createCompanyCustomerItemNumber($this->companyTransfer->getIdCompanyOrFail(), $this->tester->haveProduct()->getIdProductConcreteOrFail(), 'SHOP-1'),
            $this->tester->createCompanyCustomerItemNumber($this->companyTransfer->getIdCompanyOrFail(), $this->tester->haveProduct()->getIdProductConcreteOrFail(), 'SHOP-2'),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers, false)->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame(
            ['0' => static::ERROR_ACCESS_DENIED, '1' => static::ERROR_ACCESS_DENIED],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey($this->companyTransfer)));
    }

    public function testCreateReturnsOwnerNotFoundForAnInactiveOrMissingCompanyUser(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true, false);
        $customerItemNumberTransfer = $this->tester->createCompanyCustomerItemNumber(
            $this->companyTransfer->getIdCompanyOrFail(),
            $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            'SHOP-1',
        );

        // Act
        $inactiveCompanyUserResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$customerItemNumberTransfer])->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
        );
        $missingCompanyUserResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$customerItemNumberTransfer])->setIdCompanyUser(999999999),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($inactiveCompanyUserResponseTransfer));
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($missingCompanyUserResponseTransfer));
    }

    public function testCreateWithoutCompanyUserDoesNotCheckThePermission(): void
    {
        // Arrange
        $this->haveCompanyUser(false);
        $customerItemNumberTransfer = $this->tester->createCompanyCustomerItemNumber(
            $this->companyTransfer->getIdCompanyOrFail(),
            $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            'BACK-OFFICE-1',
        );

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$customerItemNumberTransfer]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testCreateUsesTheOwnerOfTheCompanyUserForEachLevel(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->haveCompanyUser(true, true, $customerTransfer);
        $expectedOwnerKeys = [
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY => $this->getOwnerKey($this->companyTransfer),
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT => sprintf('bu%d', $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail()),
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER => sprintf('c%d-cu%d', $this->companyTransfer->getIdCompanyOrFail(), $customerTransfer->getIdCustomerOrFail()),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                (new CustomerItemNumberTransfer())->setIdProductConcrete($this->tester->haveProduct()->getIdProductConcreteOrFail())->setItemNumber('SHOP-1'),
            ])->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($expectedOwnerKeys[$ownerLevel]));
    }

    /**
     * @return array<string, list<string>>
     */
    protected function getOwnerLevelsDataProvider(): array
    {
        return [
            'company' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY],
            'company business unit' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT],
            'customer' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER],
        ];
    }

    /**
     * A storefront request addresses a row by the owner of its company user and the product, never by a row
     * id, so the row of another owner is out of reach by construction. Naming the product that other owner
     * holds a number for writes the caller's own number for that product and leaves the other row as it was.
     *
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testSaveChangesOwnMappingAndLeavesTheMappingOfAnotherOwnerOfTheSameCompanyUntouched(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->haveCompanyUser(true, true, $customerTransfer);
        [$ownCustomerItemNumberTransfer, $otherCustomerItemNumberTransfer] = $this->haveOwnAndOtherOwnerCustomerItemNumbers($ownerLevel, $customerTransfer);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                (new CustomerItemNumberTransfer())
                    ->setIdProductConcrete($ownCustomerItemNumberTransfer->getIdProductConcreteOrFail())
                    ->setItemNumber('OWN-2'),
                (new CustomerItemNumberTransfer())
                    ->setIdProductConcrete($otherCustomerItemNumberTransfer->getIdProductConcreteOrFail())
                    ->setItemNumber('OTHER-2'),
            ], false)->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertSame('OWN-2', $this->tester->getCustomerItemNumberEntity($ownCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
        $this->assertSame('OTHER-1', $this->tester->getCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testDeleteDeactivatesOwnMappingsAndReturnsNotFoundForTheMappingOfAnotherOwnerOfTheSameCompany(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->haveCompanyUser(true, true, $customerTransfer);
        [$ownCustomerItemNumberTransfer, $otherCustomerItemNumberTransfer] = $this->haveOwnAndOtherOwnerCustomerItemNumbers($ownerLevel, $customerTransfer);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())
                ->setCustomerItemNumberIds([
                    $ownCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                    $otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
                ])
                ->setIsTransactional(false)
                ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame(['1' => static::ERROR_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $ownCustomerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($ownCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertFalse($ownCustomerItemNumberEntity->getIsActive());
        $this->assertSame('OWN-1', $ownCustomerItemNumberEntity->getItemNumber());
        $this->assertSame('storefront', $ownCustomerItemNumberEntity->getSource());
        $this->assertTrue($this->tester->getCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
        $this->assertSame('OTHER-1', $this->tester->getCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
    }

    public function testDeleteReturnsAccessDeniedWhenTheCompanyUserHasNoPermission(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(false);
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, 'OWN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())
                ->addIdCustomerItemNumber($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_ACCESS_DENIED], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertNotNull($this->tester->findCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
    }

    public function testGetReturnsOnlyTheMappingsOfTheOwnerOfTheCompanyUser(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(false);
        $ownCustomerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, 'OWN-1');
        $otherCustomerItemNumberTransfer = $this->haveCustomerItemNumber($this->otherCompanyTransfer, 'OTHER-1');
        $customerItemNumberConditionsTransfer = (new CustomerItemNumberConditionsTransfer())
            ->addIdCustomerItemNumber($ownCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())
            ->addIdCustomerItemNumber($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())
            ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail());

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions($customerItemNumberConditionsTransfer),
        );
        $otherOwnerKeyCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->addOwnerKey($this->getOwnerKey($this->otherCompanyTransfer))
                    ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail()),
            ),
        );

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame('OWN-1', $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
        $this->assertCount(0, $otherOwnerKeyCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame([], $customerItemNumberConditionsTransfer->getOwnerKeys());
    }

    protected function haveCompanyUser(bool $hasPermission, bool $isActive = true, ?CustomerTransfer $customerTransfer = null): CompanyUserTransfer
    {
        $customerTransfer ??= $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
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

    /**
     * The other owner is in the same company where the level allows it: a sibling business unit, another customer
     * with a company user in the company. At level company the other owner is another company.
     *
     * @return array{0: \Generated\Shared\Transfer\CustomerItemNumberTransfer, 1: \Generated\Shared\Transfer\CustomerItemNumberTransfer}
     */
    protected function haveOwnAndOtherOwnerCustomerItemNumbers(string $ownerLevel, CustomerTransfer $customerTransfer): array
    {
        $idCompany = $this->companyTransfer->getIdCompanyOrFail();

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            $idSiblingCompanyBusinessUnit = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer)->getIdCompanyBusinessUnitOrFail();
            $idCompanyBusinessUnit = $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail();

            return [
                $this->haveOwnerCustomerItemNumber([CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idCompanyBusinessUnit], sprintf('bu%d', $idCompanyBusinessUnit), 'OWN-1'),
                $this->haveOwnerCustomerItemNumber([CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idSiblingCompanyBusinessUnit], sprintf('bu%d', $idSiblingCompanyBusinessUnit), 'OTHER-1'),
            ];
        }

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER) {
            $idCustomer = $customerTransfer->getIdCustomerOrFail();
            $idOtherCustomer = $this->tester->haveCustomerWithCompanyUser($this->companyTransfer)->getIdCustomerOrFail();

            return [
                $this->haveOwnerCustomerItemNumber([CustomerItemNumberTransfer::ID_CUSTOMER => $idCustomer], sprintf('c%d-cu%d', $idCompany, $idCustomer), 'OWN-1'),
                $this->haveOwnerCustomerItemNumber([CustomerItemNumberTransfer::ID_CUSTOMER => $idOtherCustomer], sprintf('c%d-cu%d', $idCompany, $idOtherCustomer), 'OTHER-1'),
            ];
        }

        return [
            $this->haveCustomerItemNumber($this->companyTransfer, 'OWN-1'),
            $this->haveCustomerItemNumber($this->otherCompanyTransfer, 'OTHER-1'),
        ];
    }

    /**
     * @param array<string, int> $ownerSeed
     */
    protected function haveOwnerCustomerItemNumber(array $ownerSeed, string $ownerKey, string $itemNumber): CustomerItemNumberTransfer
    {
        return $this->tester->haveCustomerItemNumber($ownerSeed + [
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $ownerKey,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    protected function haveCustomerItemNumber(CompanyTransfer $companyTransfer, string $itemNumber): CustomerItemNumberTransfer
    {
        return $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $this->getOwnerKey($companyTransfer),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    protected function getOwnerKey(CompanyTransfer $companyTransfer): string
    {
        return sprintf('c%d', $companyTransfer->getIdCompanyOrFail());
    }
}
