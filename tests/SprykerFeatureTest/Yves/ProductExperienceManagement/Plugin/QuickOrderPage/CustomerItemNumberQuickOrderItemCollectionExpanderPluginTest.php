<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Yves\ProductExperienceManagement\Plugin\QuickOrderPage;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\QuickOrderItemTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Plugin\QuickOrderPage\CustomerItemNumberQuickOrderItemCollectionExpanderPlugin;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeatureTest\Yves\ProductExperienceManagement\ProductExperienceManagementYvesTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Yves
 * @group ProductExperienceManagement
 * @group Plugin
 * @group QuickOrderPage
 * @group CustomerItemNumberQuickOrderItemCollectionExpanderPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberQuickOrderItemCollectionExpanderPluginTest extends Unit
{
    protected ProductExperienceManagementYvesTester $tester;

    protected function _before(): void
    {
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn('en_US');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE, $localeClientMock);
    }

    public function testExpandReplacesAMatchedItemNumberWithTheMappedSkuAndKeepsTheQuantity(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->once(), ['ACME-1' => 'sku-1'], [' acme-1 ', 'unknown']);
        $this->mockProductStorageClient($this->once(), []);

        // Act
        $quickOrderItemTransfers = (new CustomerItemNumberQuickOrderItemCollectionExpanderPlugin())->expand([
            $this->createItem(' acme-1 ', 3),
            $this->createItem('unknown', 1),
        ]);

        // Assert
        $this->assertSame([['sku-1', 3], ['unknown', 1]], $this->getSkusAndQuantities($quickOrderItemTransfers));
    }

    public function testExpandAddsTheMatchedProductFirstAndKeepsTheRowWhenTheValueIsAlsoASku(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->once(), ['A-1' => 'sku-1'], ['a-1']);
        $this->mockProductStorageClient($this->once(), ['A-1']);

        // Act
        $quickOrderItemTransfers = (new CustomerItemNumberQuickOrderItemCollectionExpanderPlugin())->expand([$this->createItem('a-1', 2)]);

        // Assert
        $this->assertSame([['sku-1', 2], ['a-1', 2]], $this->getSkusAndQuantities($quickOrderItemTransfers));
    }

    public function testExpandAddsOneRowWhenTheItemNumberIsTheSkuOfTheMappedProduct(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->once(), ['SKU-1' => 'sku-1'], ['SKU-1']);
        $this->mockProductStorageClient($this->once(), ['sku-1']);

        // Act
        $quickOrderItemTransfers = (new CustomerItemNumberQuickOrderItemCollectionExpanderPlugin())->expand([$this->createItem('SKU-1', 1)]);

        // Assert
        $this->assertSame([['sku-1', 1]], $this->getSkusAndQuantities($quickOrderItemTransfers));
    }

    public function testExpandDoesNotReadTheSkusWhenNoItemNumberMatches(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->once(), [], ['sku-9']);
        $this->mockProductStorageClient($this->never(), []);
        $quickOrderItemTransfers = [$this->createItem('sku-9', 1)];

        // Act
        $expandedQuickOrderItemTransfers = (new CustomerItemNumberQuickOrderItemCollectionExpanderPlugin())->expand($quickOrderItemTransfers);

        // Assert
        $this->assertSame($quickOrderItemTransfers, $expandedQuickOrderItemTransfers);
    }

    public function testExpandReadsNothingWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockProductExperienceManagementClient($this->never(), [], []);
        $this->mockProductStorageClient($this->never(), []);

        // Act
        $quickOrderItemTransfers = (new CustomerItemNumberQuickOrderItemCollectionExpanderPlugin())->expand([$this->createItem('a-1', 1)]);

        // Assert
        $this->assertSame([['a-1', 1]], $this->getSkusAndQuantities($quickOrderItemTransfers));
    }

    public function testExpandReadsNothingWithoutAValue(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->never(), [], []);

        // Act
        $quickOrderItemTransfers = (new CustomerItemNumberQuickOrderItemCollectionExpanderPlugin())->expand([$this->createItem(' ', 1)]);

        // Assert
        $this->assertCount(1, $quickOrderItemTransfers);
    }

    protected function createItem(string $sku, int $quantity): QuickOrderItemTransfer
    {
        return (new QuickOrderItemTransfer())->setSku($sku)->setQuantity($quantity);
    }

    /**
     * @param list<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return list<array{string|null, int|null}>
     */
    protected function getSkusAndQuantities(array $quickOrderItemTransfers): array
    {
        return array_map(static fn (QuickOrderItemTransfer $transfer): array => [$transfer->getSku(), $transfer->getQuantity()], $quickOrderItemTransfers);
    }

    protected function mockCompanyUserClient(?CompanyUserTransfer $companyUserTransfer): void
    {
        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->method('findCompanyUser')->willReturn($companyUserTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);
    }

    /**
     * @param array<string, string> $skusByItemNumber
     * @param list<string> $expectedItemNumbers
     */
    protected function mockProductExperienceManagementClient(InvocationOrder $invocationRule, array $skusByItemNumber, array $expectedItemNumbers): void
    {
        $customerItemNumberCollectionTransfer = new CustomerItemNumberCollectionTransfer();

        foreach ($skusByItemNumber as $itemNumber => $sku) {
            $customerItemNumberCollectionTransfer->addCustomerItemNumber((new CustomerItemNumberTransfer())->setItemNumber($itemNumber)->setSku($sku));
        }

        $clientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $clientMock->expects($invocationRule)
            ->method('getCustomerItemNumberCollection')
            ->with($this->callback(function (CustomerItemNumberCriteriaTransfer $criteriaTransfer) use ($expectedItemNumbers): bool {
                $conditionsTransfer = $criteriaTransfer->getCustomerItemNumberConditionsOrFail();
                $this->assertNotNull($conditionsTransfer->getCompanyUser());
                $this->assertSame(array_map('trim', $expectedItemNumbers), $conditionsTransfer->getItemNumbers());

                return true;
            }))
            ->willReturn($customerItemNumberCollectionTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $clientMock);
    }

    /**
     * @param list<string> $existingSkus
     */
    protected function mockProductStorageClient(InvocationOrder $invocationRule, array $existingSkus): void
    {
        $productStorageClientMock = $this->createMock(ProductStorageClientInterface::class);
        $productStorageClientMock->expects($invocationRule)
            ->method('getBulkProductConcreteStorageDataByMapping')
            ->willReturn(array_map(static fn (string $sku): array => ['sku' => $sku], $existingSkus));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_STORAGE, $productStorageClientMock);
    }
}
