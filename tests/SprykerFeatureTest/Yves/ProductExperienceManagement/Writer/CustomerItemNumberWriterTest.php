<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Yves\ProductExperienceManagement\Writer;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory;
use SprykerFeatureTest\Yves\ProductExperienceManagement\ProductExperienceManagementYvesTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Yves
 * @group ProductExperienceManagement
 * @group Writer
 * @group CustomerItemNumberWriterTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberWriterTest extends Unit
{
    protected const int ID_COMPANY_USER = 11;

    protected const int ID_PRODUCT_CONCRETE = 22;

    protected ProductExperienceManagementYvesTester $tester;

    public function testSaveSendsOneSaveRequestWithTheCompanyUserOfTheSessionAndAnActiveStatus(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setIdCompanyUser(static::ID_COMPANY_USER));
        $customerItemNumberCollectionResponseTransfer = new CustomerItemNumberCollectionResponseTransfer();
        $productExperienceManagementClientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $productExperienceManagementClientMock->expects($this->once())
            ->method('saveCustomerItemNumberCollection')
            ->with($this->callback(function (CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer): bool {
                $customerItemNumberTransfer = $customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers()->offsetGet(0);

                return $customerItemNumberCollectionRequestTransfer->getIdCompanyUser() === static::ID_COMPANY_USER
                    && $customerItemNumberCollectionRequestTransfer->getIsTransactional() === true
                    && $customerItemNumberCollectionRequestTransfer->getCustomerItemNumbers()->count() === 1
                    && $customerItemNumberTransfer->getIdProductConcrete() === static::ID_PRODUCT_CONCRETE
                    && $customerItemNumberTransfer->getItemNumber() === 'PDP-1'
                    && $customerItemNumberTransfer->getIsActive() === true;
            }))
            ->willReturn($customerItemNumberCollectionResponseTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $productExperienceManagementClientMock);

        // Act
        $actualResponseTransfer = (new ProductExperienceManagementFactory())
            ->createCustomerItemNumberWriter()
            ->saveCustomerItemNumber(static::ID_PRODUCT_CONCRETE, 'PDP-1');

        // Assert
        $this->assertSame($customerItemNumberCollectionResponseTransfer, $actualResponseTransfer);
    }

    public function testSaveReturnsOwnerNotFoundWithoutZedCallWhenTheCustomerHasNoCompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $productExperienceManagementClientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $productExperienceManagementClientMock->expects($this->never())->method('saveCustomerItemNumberCollection');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $productExperienceManagementClientMock);

        // Act
        $customerItemNumberCollectionResponseTransfer = (new ProductExperienceManagementFactory())
            ->createCustomerItemNumberWriter()
            ->saveCustomerItemNumber(static::ID_PRODUCT_CONCRETE, 'PDP-1');

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame(
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND,
            $customerItemNumberCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage(),
        );
    }

    public function testDeleteSendsOneDeleteRequestWithTheCompanyUserOfTheSession(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setIdCompanyUser(static::ID_COMPANY_USER));
        $customerItemNumberCollectionResponseTransfer = new CustomerItemNumberCollectionResponseTransfer();
        $productExperienceManagementClientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $productExperienceManagementClientMock->expects($this->once())
            ->method('deleteCustomerItemNumberCollection')
            ->with($this->callback(static fn (CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer): bool => $customerItemNumberCollectionDeleteRequestTransfer->getIdCompanyUser() === static::ID_COMPANY_USER
                && $customerItemNumberCollectionDeleteRequestTransfer->getIsTransactional() === true
                && $customerItemNumberCollectionDeleteRequestTransfer->getProductConcreteIds() === [static::ID_PRODUCT_CONCRETE]))
            ->willReturn($customerItemNumberCollectionResponseTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $productExperienceManagementClientMock);

        // Act
        $actualResponseTransfer = (new ProductExperienceManagementFactory())
            ->createCustomerItemNumberWriter()
            ->deleteCustomerItemNumber(static::ID_PRODUCT_CONCRETE);

        // Assert
        $this->assertSame($customerItemNumberCollectionResponseTransfer, $actualResponseTransfer);
    }

    public function testDeleteReturnsOwnerNotFoundWithoutZedCallWhenTheCustomerHasNoCompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $productExperienceManagementClientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $productExperienceManagementClientMock->expects($this->never())->method('deleteCustomerItemNumberCollection');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $productExperienceManagementClientMock);

        // Act
        $customerItemNumberCollectionResponseTransfer = (new ProductExperienceManagementFactory())
            ->createCustomerItemNumberWriter()
            ->deleteCustomerItemNumber(static::ID_PRODUCT_CONCRETE);

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionResponseTransfer->getErrors());
        $this->assertSame(
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND,
            $customerItemNumberCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage(),
        );
    }

    protected function mockCompanyUserClient(?CompanyUserTransfer $companyUserTransfer): void
    {
        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->method('findCompanyUser')->willReturn($companyUserTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);
    }
}
