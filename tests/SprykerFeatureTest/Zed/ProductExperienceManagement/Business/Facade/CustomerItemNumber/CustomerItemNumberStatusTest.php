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
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use Spryker\Zed\CompanyRole\Communication\Plugin\PermissionStoragePlugin;
use Spryker\Zed\Permission\PermissionDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\Plugin\Permission\ManageCustomerItemNumbersPermissionPlugin;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Status, source, last change and soft delete, once for each owner level.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Facade
 * @group CustomerItemNumber
 * @group CustomerItemNumberStatusTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberStatusTest extends Unit
{
    protected const string LOCALE_NAME = 'en_US';

    protected ProductExperienceManagementBusinessTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected CompanyBusinessUnitTransfer $companyBusinessUnitTransfer;

    protected CustomerTransfer $customerTransfer;

    protected CompanyUserTransfer $companyUserTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin());
        $this->tester->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION_STORAGE, [new PermissionStoragePlugin()]);
        $this->companyTransfer = $this->tester->haveCompany();
        $this->companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer);
        $this->customerTransfer = $this->tester->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);
        $this->companyUserTransfer = $this->haveCompanyUser();
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testStorefrontDeleteDeactivatesTheRowWithSourceAndUserName(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'OWN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())
                ->setProductConcreteIds([$customerItemNumberTransfer->getIdProductConcreteOrFail()])
                ->setIdCompanyUser($this->companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertFalse($customerItemNumberEntity->getIsActive());
        $this->assertSame('OWN-1', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT, $customerItemNumberEntity->getSource());
        $this->assertSame($this->getCustomerName(), $customerItemNumberEntity->getUpdatedBy());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testStorefrontDeleteSkipsAnAlreadyInactiveProduct(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'OWN-1', false);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())
                ->setProductConcreteIds([$customerItemNumberTransfer->getIdProductConcreteOrFail()])
                ->setIdCompanyUser($this->companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertCount(0, $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testStorefrontSaveReactivatesTheInactiveRowOfTheProduct(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'OLD-1', false);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                (new CustomerItemNumberTransfer())
                    ->setIdProductConcrete($customerItemNumberTransfer->getIdProductConcreteOrFail())
                    ->setItemNumber('NEW-1'),
            ])->setIdCompanyUser($this->companyUserTransfer->getIdCompanyUserOrFail()),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertTrue($customerItemNumberEntity->getIsActive());
        $this->assertSame('NEW-1', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT, $customerItemNumberEntity->getSource());
        $this->assertSame($this->getCustomerName(), $customerItemNumberEntity->getUpdatedBy());
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($customerItemNumberTransfer->getOwnerKeyOrFail()));
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testCreateReactivatesTheInactiveRowOfTheSameProductAndStoresTheGivenLastChange(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'OLD-1', false);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem($ownerLevel, $customerItemNumberTransfer->getIdProductConcreteOrFail(), 'NEW-1')
                    ->setSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE)
                    ->setUpdatedBy('Admin User'),
            ]),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($customerItemNumberTransfer->getOwnerKeyOrFail()));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertTrue($customerItemNumberEntity->getIsActive());
        $this->assertSame('NEW-1', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE, $customerItemNumberEntity->getSource());
        $this->assertSame('Admin User', $customerItemNumberEntity->getUpdatedBy());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testCreateWithoutSourceDefaultsToBackOffice(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$this->createOwnerRequestItem($ownerLevel, $idProductConcrete, 'NEW-1')]),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity(
            $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->offsetGet(0)->getIdCustomerItemNumberOrFail(),
        );
        $this->assertTrue($customerItemNumberEntity->getIsActive());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE, $customerItemNumberEntity->getSource());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testSameNumberInactiveOnAnotherProductCanBeUsedAgain(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $inactiveCustomerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'SHARED-1', false);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$this->createOwnerRequestItem($ownerLevel, $idProductConcrete, 'SHARED-1')]),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($inactiveCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
        $this->assertSame(
            [$idProductConcrete => 'SHARED-1'],
            $this->tester->getActiveItemNumbersIndexedByIdProductConcrete($inactiveCustomerItemNumberTransfer->getOwnerKeyOrFail()),
        );
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testCreateRejectsANumberThatIsActiveOnAnotherProductAndKeepsTheInactiveRowInactive(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $this->haveOwnerCustomerItemNumber($ownerLevel, 'TAKEN-1');
        $inactiveCustomerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'OLD-1', false);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem($ownerLevel, $inactiveCustomerItemNumberTransfer->getIdProductConcreteOrFail(), 'TAKEN-1'),
            ], false),
        );

        // Assert
        $this->assertSame(
            ['0' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($inactiveCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertFalse($customerItemNumberEntity->getIsActive());
        $this->assertSame('OLD-1', $customerItemNumberEntity->getItemNumber());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testUpdateToActiveFailsWithDuplicateWhenTheNumberIsActiveOnAnotherProduct(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $this->haveOwnerCustomerItemNumber($ownerLevel, 'TAKEN-1');
        $inactiveCustomerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'TAKEN-1', false);

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem($ownerLevel, $inactiveCustomerItemNumberTransfer->getIdProductConcreteOrFail(), 'TAKEN-1')
                    ->setIsActive(true),
            ], false),
        );

        // Assert
        $this->assertSame(
            ['0' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($inactiveCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testMovingANumberTwiceAndRemovingItEachTimeNeverFails(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $firstTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'MOVE-1');
        $idCompanyUser = $this->companyUserTransfer->getIdCompanyUserOrFail();
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();

        // Act
        $firstDeleteResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())->setProductConcreteIds([$firstTransfer->getIdProductConcreteOrFail()])->setIdCompanyUser($idCompanyUser),
        );
        $createResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$this->createOwnerRequestItem($ownerLevel, $idProductConcrete, 'MOVE-1')]),
        );
        $secondDeleteResponseTransfer = $this->tester->getFacade()->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())->setProductConcreteIds([$idProductConcrete])->setIdCompanyUser($idCompanyUser),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($firstDeleteResponseTransfer));
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($createResponseTransfer));
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($secondDeleteResponseTransfer));
        $this->assertSame([], $this->tester->getActiveItemNumbersIndexedByIdProductConcrete($firstTransfer->getOwnerKeyOrFail()));
        $this->assertSame(2, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($firstTransfer->getOwnerKeyOrFail()));
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testBackOfficeDeactivateWorksWhileTheSameNumberIsInactiveOnAnotherProduct(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $this->haveOwnerCustomerItemNumber($ownerLevel, 'SAME-1', false);
        $activeTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'SAME-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem($ownerLevel, $activeTransfer->getIdProductConcreteOrFail(), 'SAME-1')
                    ->setIsActive(false)
                    ->setSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE)
                    ->setUpdatedBy('Admin User'),
            ], false),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertFalse($this->tester->getCustomerItemNumberEntity($activeTransfer->getIdCustomerItemNumberOrFail())->getIsActive());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testEditingAnInactiveRowToANumberUsedElsewhereKeepsItInactiveWithoutAnError(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $this->haveOwnerCustomerItemNumber($ownerLevel, 'USED-1', false);
        $this->haveOwnerCustomerItemNumber($ownerLevel, 'USED-1');
        $inactiveTransfer = $this->haveOwnerCustomerItemNumber($ownerLevel, 'OLD-1', false);

        // Act
        $explicitStatusResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem($ownerLevel, $inactiveTransfer->getIdProductConcreteOrFail(), 'USED-1')
                    ->setIsActive(false),
            ], false),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($explicitStatusResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($inactiveTransfer->getIdCustomerItemNumberOrFail());
        $this->assertSame('USED-1', $customerItemNumberEntity->getItemNumber());
        $this->assertFalse($customerItemNumberEntity->getIsActive());
    }

    public function testUpdateSavesSourceUpdatedByAndStatusWhenTheyAreGiven(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY, 'ACME-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem(
                    ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
                    $customerItemNumberTransfer->getIdProductConcreteOrFail(),
                    'ACME-1-NEW',
                )
                    ->setSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE)
                    ->setUpdatedBy('Admin User')
                    ->setIsActive(false),
            ], false),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertSame('ACME-1-NEW', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE, $customerItemNumberEntity->getSource());
        $this->assertSame('Admin User', $customerItemNumberEntity->getUpdatedBy());
        $this->assertFalse($customerItemNumberEntity->getIsActive());
    }

    /**
     * `source` and `updatedBy` describe THIS change, so neither is carried over from the one before it. The
     * facade defaults the source to `back_office`, but it does not invent a user name: `updatedBy` is stored
     * as `null`, and naming the user is the caller's job. The status is the one field that does carry over,
     * as it is a property of the row rather than of the change.
     */
    public function testUpdateDefaultsTheSourceAndClearsUpdatedByAndKeepsTheStatusWhenTheyAreNotGiven(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d', $this->companyTransfer->getIdCompanyOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => 'ACME-1',
            CustomerItemNumberTransfer::SOURCE => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT,
            CustomerItemNumberTransfer::UPDATED_BY => 'Jane Doe',
        ]);

        // Act
        $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem(
                    ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
                    $customerItemNumberTransfer->getIdProductConcreteOrFail(),
                    'ACME-1-NEW',
                ),
            ], false),
        );

        // Assert
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertSame('ACME-1-NEW', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE, $customerItemNumberEntity->getSource());
        $this->assertNull($customerItemNumberEntity->getUpdatedBy());
        $this->assertTrue($customerItemNumberEntity->getIsActive());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testLimitPerOwnerCountsOnlyActiveRows(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $this->tester->mockConfigMethod('getCustomerItemNumberLimitPerOwner', 1);
        $this->haveOwnerCustomerItemNumber($ownerLevel, 'INACTIVE-1', false);
        $firstProductConcreteTransfer = $this->tester->haveProduct();
        $secondProductConcreteTransfer = $this->tester->haveProduct();

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createOwnerRequestItem($ownerLevel, $firstProductConcreteTransfer->getIdProductConcreteOrFail(), 'NEW-1'),
                $this->createOwnerRequestItem($ownerLevel, $secondProductConcreteTransfer->getIdProductConcreteOrFail(), 'NEW-2'),
            ], false),
        );

        // Assert
        $this->assertSame(
            ['1' => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    protected function getOwnerLevelsDataProvider(): array
    {
        return [
            'company' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY],
            'company business unit' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT],
            'customer' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER],
        ];
    }

    protected function getCustomerName(): string
    {
        return trim(sprintf('%s %s', $this->customerTransfer->getFirstName(), $this->customerTransfer->getLastName()));
    }

    protected function createOwnerRequestItem(string $ownerLevel, int $idProductConcrete, string $itemNumber): CustomerItemNumberTransfer
    {
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())
            ->setIdCompany($this->companyTransfer->getIdCompanyOrFail())
            ->setIdProductConcrete($idProductConcrete)
            ->setItemNumber($itemNumber);

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            $customerItemNumberTransfer->setIdCompanyBusinessUnit($this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail());
        }

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER) {
            $customerItemNumberTransfer->setIdCustomer($this->customerTransfer->getIdCustomerOrFail());
        }

        return $customerItemNumberTransfer;
    }

    protected function haveOwnerCustomerItemNumber(
        string $ownerLevel,
        string $itemNumber,
        bool $isActive = true,
        string $source = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
    ): CustomerItemNumberTransfer {
        $idCompany = $this->companyTransfer->getIdCompanyOrFail();
        $seed = [
            CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d', $idCompany),
        ];

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            $idCompanyBusinessUnit = $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail();
            $seed[CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT] = $idCompanyBusinessUnit;
            $seed[CustomerItemNumberTransfer::OWNER_KEY] = sprintf('bu%d', $idCompanyBusinessUnit);
        }

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER) {
            $idCustomer = $this->customerTransfer->getIdCustomerOrFail();
            $seed[CustomerItemNumberTransfer::ID_CUSTOMER] = $idCustomer;
            $seed[CustomerItemNumberTransfer::OWNER_KEY] = sprintf('c%d-cu%d', $idCompany, $idCustomer);
        }

        return $this->tester->haveCustomerItemNumber($seed + [
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => $isActive,
            CustomerItemNumberTransfer::SOURCE => $source,
        ]);
    }

    protected function haveCompanyUser(): CompanyUserTransfer
    {
        $companyUserTransfer = $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $this->companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::CUSTOMER => $this->customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $this->customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ]);

        $companyRoleTransfer = $this->tester->haveCompanyRole([
            CompanyRoleTransfer::FK_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CompanyRoleTransfer::PERMISSION_COLLECTION => (new PermissionCollectionTransfer())
                ->addPermission($this->tester->havePermission(new ManageCustomerItemNumbersPermissionPlugin())),
        ]);
        $companyUserTransfer->setCompanyRoleCollection((new CompanyRoleCollectionTransfer())->addRole($companyRoleTransfer));
        $this->tester->assignCompanyRolesToCompanyUser($companyUserTransfer);

        return $companyUserTransfer;
    }
}
