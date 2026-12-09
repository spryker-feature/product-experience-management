<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Glue\ProductExperienceManagement\StorefrontApi\Plugin\ProductsRestApi;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Glue\ProductExperienceManagement\Plugin\ProductsRestApi\CustomerItemNumberConcreteProductsResourceBulkExpanderPlugin;
use SprykerFeature\Glue\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeatureTest\Glue\ProductExperienceManagement\ProductExperienceManagementStorefrontApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group ProductExperienceManagement
 * @group StorefrontApi
 * @group Plugin
 * @group ProductsRestApi
 * @group CustomerItemNumberConcreteProductsResourceBulkExpanderPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberConcreteProductsResourceBulkExpanderPluginTest extends Unit
{
    protected const int ID_COMPANY = 7;

    protected const int ID_PRODUCT_CONCRETE_MAPPED = 101;

    protected const int ID_PRODUCT_CONCRETE_UNMAPPED = 102;

    protected const string ITEM_NUMBER = 'ACME-1001';

    protected ProductExperienceManagementStorefrontApiTester $tester;

    /**
     * @var array<\Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer>
     */
    protected array $customerItemNumberCriteriaTransfers = [];

    public function testExpandSetsTheItemNumberOfTheCompanyUserWithOneClientCallForAllConcreteProducts(): void
    {
        // Arrange
        $this->setUpClient();
        $customerTransfer = (new CustomerTransfer())->setCompanyUserTransfer((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));

        // Act
        $concreteProductsRestAttributesTransfers = $this->createPlugin()->expand($this->createConcreteProductsRestAttributesTransfers(), $customerTransfer);

        // Assert
        $this->assertSame(static::ITEM_NUMBER, $concreteProductsRestAttributesTransfers[static::ID_PRODUCT_CONCRETE_MAPPED]->getCustomerItemNumber());
        $this->assertNull($concreteProductsRestAttributesTransfers[static::ID_PRODUCT_CONCRETE_UNMAPPED]->getCustomerItemNumber());
        $this->assertCount(1, $this->customerItemNumberCriteriaTransfers);
        $conditionsTransfer = $this->customerItemNumberCriteriaTransfers[0]->getCustomerItemNumberConditionsOrFail();
        $this->assertSame([static::ID_PRODUCT_CONCRETE_MAPPED, static::ID_PRODUCT_CONCRETE_UNMAPPED], $conditionsTransfer->getProductConcreteIds());
        $this->assertSame(static::ID_COMPANY, $conditionsTransfer->getCompanyUserOrFail()->getFkCompany());
    }

    public function testExpandLeavesTheAttributesUnchangedForACustomerWithoutACompanyUser(): void
    {
        // Arrange
        $this->setUpClient();

        // Act
        $concreteProductsRestAttributesTransfers = $this->createPlugin()->expand($this->createConcreteProductsRestAttributesTransfers(), new CustomerTransfer());

        // Assert
        $this->assertNull($concreteProductsRestAttributesTransfers[static::ID_PRODUCT_CONCRETE_MAPPED]->getCustomerItemNumber());
        $this->assertSame([], $this->customerItemNumberCriteriaTransfers);
    }

    public function testExpandLeavesTheAttributesUnchangedForAGuestWithoutACustomerAndDoesNotCallTheClient(): void
    {
        // Arrange
        $this->setUpClient();

        // Act
        $concreteProductsRestAttributesTransfers = $this->createPlugin()->expand($this->createConcreteProductsRestAttributesTransfers(), null);

        // Assert
        $this->assertNull($concreteProductsRestAttributesTransfers[static::ID_PRODUCT_CONCRETE_MAPPED]->getCustomerItemNumber());
        $this->assertSame([], $this->customerItemNumberCriteriaTransfers);
    }

    protected function setUpClient(): void
    {
        $this->tester->setDependency(
            ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT,
            Stub::makeEmpty(ProductExperienceManagementClientInterface::class, [
                'getCustomerItemNumberCollection' => function (CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer): CustomerItemNumberCollectionTransfer {
                    $this->customerItemNumberCriteriaTransfers[] = $customerItemNumberCriteriaTransfer;

                    return (new CustomerItemNumberCollectionTransfer())->addCustomerItemNumber(
                        (new CustomerItemNumberTransfer())->setIdProductConcrete(static::ID_PRODUCT_CONCRETE_MAPPED)->setItemNumber(static::ITEM_NUMBER),
                    );
                },
            ]),
        );
    }

    protected function createPlugin(): CustomerItemNumberConcreteProductsResourceBulkExpanderPlugin
    {
        return new CustomerItemNumberConcreteProductsResourceBulkExpanderPlugin();
    }

    /**
     * @return array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    protected function createConcreteProductsRestAttributesTransfers(): array
    {
        return [
            static::ID_PRODUCT_CONCRETE_MAPPED => (new ConcreteProductsRestAttributesTransfer())->setSku('101_1'),
            static::ID_PRODUCT_CONCRETE_UNMAPPED => (new ConcreteProductsRestAttributesTransfer())->setSku('102_1'),
        ];
    }
}
