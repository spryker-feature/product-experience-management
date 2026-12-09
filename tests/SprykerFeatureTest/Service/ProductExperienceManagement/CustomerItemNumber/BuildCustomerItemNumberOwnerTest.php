<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Service\ProductExperienceManagement\CustomerItemNumber;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Service\ProductExperienceManagement\ProductExperienceManagementServiceTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Service
 * @group ProductExperienceManagement
 * @group CustomerItemNumber
 * @group BuildCustomerItemNumberOwnerTest
 * Add your own group annotations below this line
 */
class BuildCustomerItemNumberOwnerTest extends Unit
{
    protected const int ID_COMPANY = 12;

    protected const int ID_COMPANY_BUSINESS_UNIT = 34;

    protected const int ID_CUSTOMER = 56;

    protected ProductExperienceManagementServiceTester $tester;

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testBuildCustomerItemNumberOwnerReturnsOwnerKeyAndOnlyTheIdsOfTheLevel(
        string $ownerLevel,
        string $expectedOwnerKey,
        ?int $expectedIdCompanyBusinessUnit,
        ?int $expectedIdCustomer,
    ): void {
        // Arrange
        $this->mockOwnerLevel($ownerLevel);

        // Act
        $customerItemNumberOwnerTransfer = $this->tester->getService()->buildCustomerItemNumberOwner($this->createFullOwnerTransfer());

        // Assert
        $this->assertSame($expectedOwnerKey, $customerItemNumberOwnerTransfer->getOwnerKey());
        $this->assertSame(static::ID_COMPANY, $customerItemNumberOwnerTransfer->getIdCompany());
        $this->assertSame($expectedIdCompanyBusinessUnit, $customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit());
        $this->assertSame($expectedIdCustomer, $customerItemNumberOwnerTransfer->getIdCustomer());
    }

    /**
     * @return array<string, array<string|int|null>>
     */
    protected function getOwnerLevelsDataProvider(): array
    {
        return [
            'company' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY, 'c12', null, null],
            'company business unit' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT, 'bu34', 34, null],
            'customer' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER, 'c12-cu56', null, 56],
        ];
    }

    public function testEverySupportedOwnerLevelBuildsAnOwnerKey(): void
    {
        foreach (ProductExperienceManagementConfig::SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS as $ownerLevel) {
            // Arrange
            $this->mockOwnerLevel($ownerLevel);

            // Act
            $customerItemNumberOwnerTransfer = $this->tester->getService()->buildCustomerItemNumberOwner($this->createFullOwnerTransfer());

            // Assert
            $this->assertNotNull($customerItemNumberOwnerTransfer->getOwnerKey(), sprintf('Level "%s" builds no owner key.', $ownerLevel));
        }
    }

    /**
     * @dataProvider getMissingIdsDataProvider
     */
    public function testBuildCustomerItemNumberOwnerReturnsNoOwnerKeyWhenARequiredIdIsMissing(
        string $ownerLevel,
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
    ): void {
        // Arrange
        $this->mockOwnerLevel($ownerLevel);

        // Act
        $resultCustomerItemNumberOwnerTransfer = $this->tester->getService()->buildCustomerItemNumberOwner($customerItemNumberOwnerTransfer);

        // Assert
        $this->assertNull($resultCustomerItemNumberOwnerTransfer->getOwnerKey());
    }

    /**
     * @return array<string, array<string|\Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer>>
     */
    protected function getMissingIdsDataProvider(): array
    {
        return [
            'company without company id' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
                (new CustomerItemNumberOwnerTransfer())->setIdCompanyBusinessUnit(static::ID_COMPANY_BUSINESS_UNIT)->setIdCustomer(static::ID_CUSTOMER),
            ],
            'company business unit without business unit id' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
                (new CustomerItemNumberOwnerTransfer())->setIdCompany(static::ID_COMPANY)->setIdCustomer(static::ID_CUSTOMER),
            ],
            'company business unit without company id' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
                (new CustomerItemNumberOwnerTransfer())->setIdCompanyBusinessUnit(static::ID_COMPANY_BUSINESS_UNIT),
            ],
            'customer without customer id' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
                (new CustomerItemNumberOwnerTransfer())->setIdCompany(static::ID_COMPANY)->setIdCompanyBusinessUnit(static::ID_COMPANY_BUSINESS_UNIT),
            ],
            'customer without company id' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
                (new CustomerItemNumberOwnerTransfer())->setIdCustomer(static::ID_CUSTOMER),
            ],
        ];
    }

    public function testBuildCustomerItemNumberOwnerReturnsNoOwnerKeyAndThrowsNothingWhenTheLevelIsNotSupported(): void
    {
        // Arrange
        $this->mockOwnerLevel('unknown_level');

        // Act
        $customerItemNumberOwnerTransfer = $this->tester->getService()->buildCustomerItemNumberOwner($this->createFullOwnerTransfer());

        // Assert
        $this->assertNull($customerItemNumberOwnerTransfer->getOwnerKey());
    }

    public function testBuildCustomerItemNumberOwnerDoesNotChangeTheGivenTransfer(): void
    {
        // Arrange
        $this->mockOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $customerItemNumberOwnerTransfer = $this->createFullOwnerTransfer();

        // Act
        $resultCustomerItemNumberOwnerTransfer = $this->tester->getService()->buildCustomerItemNumberOwner($customerItemNumberOwnerTransfer);

        // Assert
        $this->assertNotSame($customerItemNumberOwnerTransfer, $resultCustomerItemNumberOwnerTransfer);
        $this->assertSame('c12', $resultCustomerItemNumberOwnerTransfer->getOwnerKey());
        $this->assertSame('caller-owner-key', $customerItemNumberOwnerTransfer->getOwnerKey());
        $this->assertSame(static::ID_CUSTOMER, $customerItemNumberOwnerTransfer->getIdCustomer());
    }

    protected function createFullOwnerTransfer(): CustomerItemNumberOwnerTransfer
    {
        return (new CustomerItemNumberOwnerTransfer())
            ->setIdCompany(static::ID_COMPANY)
            ->setIdCompanyBusinessUnit(static::ID_COMPANY_BUSINESS_UNIT)
            ->setIdCustomer(static::ID_CUSTOMER)
            ->setOwnerKey('caller-owner-key');
    }

    protected function mockOwnerLevel(string $ownerLevel): void
    {
        $this->tester->mockSharedConfigMethod('getCustomerItemNumberOwnerLevel', $ownerLevel);
    }
}
