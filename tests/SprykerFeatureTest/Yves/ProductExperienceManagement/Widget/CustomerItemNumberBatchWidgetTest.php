<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Yves\ProductExperienceManagement\Widget;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\ProductViewTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Yves\ProductExperienceManagement\Widget\CustomerItemNumberBatchWidget;
use SprykerFeatureTest\Yves\ProductExperienceManagement\ProductExperienceManagementYvesTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Yves
 * @group ProductExperienceManagement
 * @group Widget
 * @group CustomerItemNumberBatchWidgetTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberBatchWidgetTest extends Unit
{
    protected ProductExperienceManagementYvesTester $tester;

    public function testGivesTheItemNumbersOfAllItemsIndexedByProductConcreteIdWithOneRead(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(1, [11 => 'ACME-11', 12 => 'ACME-12'], [11, 12, 13], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget([
            $this->createProductView(11),
            $this->createProductView(12),
            $this->createProductView(13),
        ]);

        // Assert
        $this->assertSame([11 => 'ACME-11', 12 => 'ACME-12'], $widget->getCustomerItemNumbers());
    }

    public function testGivesTheItemNumbersOfCartItemsIndexedByTheIdOfTheItem(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(1, [21 => 'ACME-21'], [21, 22], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget([
            (new ItemTransfer())->setId(21),
            (new ItemTransfer())->setId(22),
        ]);

        // Assert
        $this->assertSame([21 => 'ACME-21'], $widget->getCustomerItemNumbers());
    }

    public function testSendsEachProductConcreteIdOnceAndSkipsIdsThatAreNull(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(1, [11 => 'ACME-11'], [11, 12], 7);
        $productTransfers = (function () {
            yield $this->createProductView(11);
            yield (new ItemTransfer())->setId(11);
            yield new ProductViewTransfer();
            yield new ItemTransfer();
            yield (new ItemTransfer())->setId(12);
        })();

        // Act
        $widget = new CustomerItemNumberBatchWidget($productTransfers);

        // Assert
        $this->assertSame([11 => 'ACME-11'], $widget->getCustomerItemNumbers());
    }

    public function testDoesNotLookUpTheCompanyUserForAnEmptyList(): void
    {
        // Arrange
        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->expects($this->never())->method('findCompanyUser');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);
        $this->mockProductExperienceManagementClient(0, [], [], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget([]);

        // Assert
        $this->assertSame([], $widget->getCustomerItemNumbers());
    }

    public function testSendsTheCompanyUserOfTheSessionToTheClient(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(8)->setIdCompanyUser(42));
        $this->mockProductExperienceManagementClient(1, [], [11], 8);

        // Act
        $widget = new CustomerItemNumberBatchWidget([$this->createProductView(11)]);

        // Assert
        $this->assertSame([], $widget->getCustomerItemNumbers());
    }

    public function testGivesTheItemNumberOfTheBundleProductOfAGroupedBundleElement(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(1, [31 => 'ACME-BUNDLE'], [21, 31], 7);
        $groupedItems = [
            (new ItemTransfer())->setId(21),
            ['bundleProduct' => (new ItemTransfer())->setId(31), 'bundleItems' => [(new ItemTransfer())->setId(32)]],
        ];

        // Act
        $widget = new CustomerItemNumberBatchWidget($groupedItems);

        // Assert
        $this->assertSame([31 => 'ACME-BUNDLE'], $widget->getCustomerItemNumbers());
    }

    public function testIgnoresAnArrayElementWithoutABundleProduct(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(1, [21 => 'ACME-21'], [21], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget([(new ItemTransfer())->setId(21), ['bundleItems' => []]]);

        // Assert
        $this->assertSame([21 => 'ACME-21'], $widget->getCustomerItemNumbers());
    }

    public function testGivesTheItemNumbersOfAnArrayObjectOfCartItems(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(1, [41 => 'ACME-41'], [41], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget(new ArrayObject([(new ItemTransfer())->setId(41)]));

        // Assert
        $this->assertSame([41 => 'ACME-41'], $widget->getCustomerItemNumbers());
    }

    public function testReadsNothingWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockProductExperienceManagementClient(0, [], [], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget([$this->createProductView(11)]);

        // Assert
        $this->assertSame([], $widget->getCustomerItemNumbers());
    }

    public function testReadsNothingForItemsWithoutAProductConcreteId(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockProductExperienceManagementClient(0, [], [], 7);

        // Act
        $widget = new CustomerItemNumberBatchWidget([new ProductViewTransfer()]);

        // Assert
        $this->assertSame([], $widget->getCustomerItemNumbers());
    }

    protected function createProductView(int $idProductConcrete): ProductViewTransfer
    {
        return (new ProductViewTransfer())->setIdProductConcrete($idProductConcrete);
    }

    protected function mockCompanyUserClient(?CompanyUserTransfer $companyUserTransfer): void
    {
        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->method('findCompanyUser')->willReturn($companyUserTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);
    }

    /**
     * @param array<int, string> $itemNumbersByIdProductConcrete
     * @param list<int> $expectedProductConcreteIds
     */
    protected function mockProductExperienceManagementClient(
        int $expectedCalls,
        array $itemNumbersByIdProductConcrete,
        array $expectedProductConcreteIds,
        int $expectedFkCompany,
    ): void {
        $customerItemNumberCollectionTransfer = new CustomerItemNumberCollectionTransfer();

        foreach ($itemNumbersByIdProductConcrete as $idProductConcrete => $itemNumber) {
            $customerItemNumberCollectionTransfer->addCustomerItemNumber(
                (new CustomerItemNumberTransfer())->setIdProductConcrete($idProductConcrete)->setItemNumber($itemNumber),
            );
        }

        $clientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $clientMock->expects($this->exactly($expectedCalls))
            ->method('getCustomerItemNumberCollection')
            ->with($this->callback(function (CustomerItemNumberCriteriaTransfer $criteriaTransfer) use ($expectedProductConcreteIds, $expectedFkCompany): bool {
                $companyUserTransfer = $criteriaTransfer->getCustomerItemNumberConditionsOrFail()->getCompanyUser();
                $this->assertNotNull($companyUserTransfer);
                $this->assertSame($expectedFkCompany, $companyUserTransfer->getFkCompany());

                return $expectedProductConcreteIds === $criteriaTransfer->getCustomerItemNumberConditionsOrFail()->getProductConcreteIds();
            }))
            ->willReturn($customerItemNumberCollectionTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $clientMock);
    }
}
