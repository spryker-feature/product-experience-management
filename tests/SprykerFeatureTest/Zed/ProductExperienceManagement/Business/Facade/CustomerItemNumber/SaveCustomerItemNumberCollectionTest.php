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
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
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
 * @group SaveCustomerItemNumberCollectionTest
 * Add your own group annotations below this line
 */
class SaveCustomerItemNumberCollectionTest extends Unit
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

    public function testSaveCreatesTheCustomerItemNumberWhenTheProductHasNoMapping(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [$this->createItem($idProductConcrete, ' PDP-1 ')]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame([$idProductConcrete => 'PDP-1'], $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()));
        $this->assertSame('PDP-1', $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
    }

    public function testSaveUpdatesTheExistingMappingOfTheProduct(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OLD-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [$this->createItem($customerItemNumberTransfer->getIdProductConcreteOrFail(), 'NEW-1')]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertSame('NEW-1', $customerItemNumberEntity->getItemNumber());
        $this->assertTrue($customerItemNumberEntity->getIsActive());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT, $customerItemNumberEntity->getSource());
        $this->assertSame(
            trim(sprintf('%s %s', $companyUserTransfer->getCustomerOrFail()->getFirstName(), $companyUserTransfer->getCustomerOrFail()->getLastName())),
            $customerItemNumberEntity->getUpdatedBy(),
        );
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    /**
     * @dataProvider provideEmptyItemNumbers
     */
    public function testSaveDoesNotChangeTheExistingMappingAndReturnsItemNumberRequiredForAnEmptyItemNumber(string $itemNumber): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OLD-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [$this->createItem($customerItemNumberTransfer->getIdProductConcreteOrFail(), $itemNumber)]),
        );

        // Assert
        $this->assertSame(
            ['0' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame('OLD-1', $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideEmptyItemNumbers(): array
    {
        return [
            'empty' => [''],
            'whitespace only' => ['  '],
        ];
    }

    public function testSaveReturnsItemNumberRequiredForAnEmptyItemNumberWhenTheProductHasNoMapping(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [$this->createItem($idProductConcrete, null)]),
        );

        // Assert
        $this->assertSame(
            ['0' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    public function testSaveReturnsAccessDeniedForCreateAndUpdateWithoutPermission(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(false);
        $updatedCustomerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OLD-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [
                $this->createItem($this->tester->haveProduct()->getIdProductConcreteOrFail(), 'NEW-1'),
                $this->createItem($updatedCustomerItemNumberTransfer->getIdProductConcreteOrFail(), 'NEW-2'),
            ]),
        );

        // Assert
        $errorAccessDenied = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED;
        $this->assertSame(
            ['0' => $errorAccessDenied, '1' => $errorAccessDenied],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
        $this->assertSame('OLD-1', $this->tester->getCustomerItemNumberEntity($updatedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
    }

    public function testSaveCreatesTheCustomerItemNumberForTheOwnerTheItemNamesWithoutCompanyUser(): void
    {
        // Arrange
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $customerItemNumberTransfer = $this->createItem($idProductConcrete, 'BO-1')
            ->setIdCompany($this->companyTransfer->getIdCompanyOrFail());

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())->addCustomerItemNumber($customerItemNumberTransfer),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame([$idProductConcrete => 'BO-1'], $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()));
    }

    /**
     * The Back Office create page saves through this method, so a product the owner already has a number for
     * must be renamed instead of rejected or mapped a second time.
     */
    public function testSaveUpdatesTheExistingMappingOfTheProductWithoutCompanyUser(): void
    {
        // Arrange
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $idCompany = $this->companyTransfer->getIdCompanyOrFail();
        $this->tester->getFacade()->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())->addCustomerItemNumber(
                $this->createItem($idProductConcrete, 'BO-OLD')->setIdCompany($idCompany),
            ),
        );

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())->addCustomerItemNumber(
                $this->createItem($idProductConcrete, 'BO-NEW')->setIdCompany($idCompany),
            ),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame([$idProductConcrete => 'BO-NEW'], $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()));
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    public function testSaveReturnsOwnerNotFoundWithoutCompanyUserAndWithoutAnOwnerOnTheItem(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->createItem($this->tester->haveProduct()->getIdProductConcreteOrFail(), 'NEW-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())->addCustomerItemNumber($customerItemNumberTransfer),
        );

        // Assert
        $this->assertSame(
            ['0' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    /**
     * The storefront method takes its owner from the company user, so an owner named on the item is ignored
     * rather than used. The number lands on the owner of the company user and the named company gets none.
     */
    public function testSaveIgnoresTheOwnerNamedOnTheItemWhenTheRequestHasACompanyUser(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $otherCompanyTransfer = $this->tester->haveCompany();
        $customerItemNumberTransfer = $this->createItem($idProductConcrete, 'OWN-1')
            ->setIdCompany($otherCompanyTransfer->getIdCompanyOrFail());

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [$customerItemNumberTransfer]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame([$idProductConcrete => 'OWN-1'], $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()));
        $this->assertSame(
            0,
            $this->tester->countCustomerItemNumberEntitiesByOwnerKey(
                sprintf('c%d', $otherCompanyTransfer->getIdCompanyOrFail()),
            ),
        );
    }

    public function testSaveReturnsTheErrorsWithTheIndexOfTheItemInTheRequest(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $updatedCustomerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OLD-1');
        $this->haveOwnCustomerItemNumber('TAKEN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [
                $this->createItem($updatedCustomerItemNumberTransfer->getIdProductConcreteOrFail(), 'NEW-1'),
                $this->createItem($this->tester->haveProduct()->getIdProductConcreteOrFail(), 'taken-1'),
            ])->setIsTransactional(false),
        );

        // Assert
        $this->assertSame(
            ['1' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame('NEW-1', $this->tester->getCustomerItemNumberEntity($updatedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
        $this->assertSame([0, 1], array_keys($customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->getArrayCopy()));
    }

    public function testSaveValidatesTheItemNumberLikeCreate(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [
                $this->createItem($this->tester->haveProduct()->getIdProductConcreteOrFail(), str_repeat('A', 256)),
            ]),
        );

        // Assert
        $this->assertSame(
            ['0' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getOwnerKey()));
    }

    public function testSaveFindsTheMappingBySkuWhenTheItemHasNoProductId(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $customerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OLD-1');
        $sku = $this->tester->getProductConcreteOfCustomerItemNumber($customerItemNumberTransfer)->getSkuOrFail();

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [(new CustomerItemNumberTransfer())->setSku($sku)->setItemNumber('NEW-1')]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame('NEW-1', $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
    }

    public function testSaveDoesNotTouchTheMappingOfAnotherOwner(): void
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
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [$this->createItem($idProductConcrete, 'OWN-1')]),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame('OTHER-1', $this->tester->getCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
        $this->assertSame([$idProductConcrete => 'OWN-1'], $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getOwnerKey()));
        $this->assertNotSame(
            $otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->offsetGet(0)->getIdCustomerItemNumber(),
        );
    }

    /**
     * Update and create run in separate transactions, so a failed create does not roll back the update of the same request.
     */
    public function testSaveKeepsAValidUpdateWhenACreateOfTheSameTransactionalRequestFails(): void
    {
        // Arrange
        $companyUserTransfer = $this->haveCompanyUser(true);
        $updatedCustomerItemNumberTransfer = $this->haveOwnCustomerItemNumber('OLD-1');
        $this->haveOwnCustomerItemNumber('TAKEN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->createSaveRequest($companyUserTransfer, [
                $this->createItem($updatedCustomerItemNumberTransfer->getIdProductConcreteOrFail(), 'NEW-1'),
                $this->createItem($this->tester->haveProduct()->getIdProductConcreteOrFail(), 'taken-1'),
            ])->setIsTransactional(true),
        );

        // Assert
        $this->assertSame(
            ['1' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame('NEW-1', $this->tester->getCustomerItemNumberEntity($updatedCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getItemNumber());
        $this->assertSame([0, 1], array_keys($customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->getArrayCopy()));
    }

    /**
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    protected function createSaveRequest(
        CompanyUserTransfer $companyUserTransfer,
        array $customerItemNumberTransfers
    ): CustomerItemNumberCollectionRequestTransfer {
        return $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers)
            ->setIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail());
    }

    protected function createItem(int $idProductConcrete, ?string $itemNumber): CustomerItemNumberTransfer
    {
        return (new CustomerItemNumberTransfer())
            ->setIdProductConcrete($idProductConcrete)
            ->setItemNumber($itemNumber);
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

    protected function haveCompanyUser(bool $hasPermission): CompanyUserTransfer
    {
        $customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $companyUserTransfer = $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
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
