<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement\Plugin\QuickOrder;

use Codeception\Test\Unit;
use Elastica\Result;
use Elastica\ResultSet;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\Storage\StorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\QuickOrder\CustomerItemNumberQuickOrderProductConcreteExpanderPlugin;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Client\ProductExperienceManagement\ProductExperienceManagementClientTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group ProductExperienceManagement
 * @group Plugin
 * @group QuickOrder
 * @group CustomerItemNumberQuickOrderProductConcreteExpanderPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberQuickOrderProductConcreteExpanderPluginTest extends Unit
{
    protected const int ID_COMPANY = 7;

    protected const int ID_PRODUCT_CONCRETE_MAPPED = 31;

    protected const int ID_PRODUCT_CONCRETE_NOT_MAPPED = 32;

    protected ProductExperienceManagementClientTester $tester;

    public function testExpandSetsTheItemNumbersOfAllProductsWithOneSearchRequest(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once());
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_MAPPED)], function (QueryInterface $query): bool {
            $this->assertCount(2, $query->getSearchQuery()->toArray()['query']['ids']['values']);

            return true;
        });
        $productConcreteTransfers = [
            (new ProductConcreteTransfer())->setIdProductConcrete(static::ID_PRODUCT_CONCRETE_MAPPED),
            (new ProductConcreteTransfer())->setIdProductConcrete(static::ID_PRODUCT_CONCRETE_NOT_MAPPED)->setCustomerItemNumber('stale'),
            new ProductConcreteTransfer(),
        ];

        // Act
        $productConcreteTransfers = (new CustomerItemNumberQuickOrderProductConcreteExpanderPlugin())->expand($productConcreteTransfers);

        // Assert
        $this->assertSame('A-1', $productConcreteTransfers[0]->getCustomerItemNumber());
        $this->assertNull($productConcreteTransfers[1]->getCustomerItemNumber());
        $this->assertNull($productConcreteTransfers[2]->getCustomerItemNumber());
    }

    public function testExpandReadsNothingWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->never());
        $this->mockSearchClient($this->never(), []);

        // Act
        $productConcreteTransfers = (new CustomerItemNumberQuickOrderProductConcreteExpanderPlugin())
            ->expand([(new ProductConcreteTransfer())->setIdProductConcrete(static::ID_PRODUCT_CONCRETE_MAPPED)]);

        // Assert
        $this->assertNull($productConcreteTransfers[0]->getCustomerItemNumber());
    }

    public function testExpandReadsNothingWithoutProductConcreteIds(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->never());
        $this->mockSearchClient($this->never(), []);

        // Act
        $productConcreteTransfers = (new CustomerItemNumberQuickOrderProductConcreteExpanderPlugin())->expand([new ProductConcreteTransfer()]);

        // Assert
        $this->assertNull($productConcreteTransfers[0]->getCustomerItemNumber());
    }

    /**
     * @return array<string, mixed>
     */
    protected function createSearchHit(string $ownerNumber, int $idProductConcrete): array
    {
        return [
            '_source' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER => $ownerNumber,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE => $idProductConcrete,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => 3,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU => 'sku-' . $idProductConcrete,
            ],
        ];
    }

    protected function mockCompanyUserClient(?CompanyUserTransfer $companyUserTransfer): void
    {
        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->method('findCompanyUser')->willReturn($companyUserTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);
    }

    protected function mockStorageClient(InvocationOrder $invocationRule): void
    {
        $storageClientMock = $this->createMock(StorageClientInterface::class);
        $storageClientMock->expects($invocationRule)->method('get')->willReturn(['_timestamp' => 1.0]);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORAGE, $storageClientMock);
    }

    /**
     * @param list<array<string, mixed>> $hits
     * @param (callable(\Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface): bool)|null $queryAssertion
     */
    protected function mockSearchClient(InvocationOrder $invocationRule, array $hits, ?callable $queryAssertion = null): void
    {
        $resultSetMock = $this->createMock(ResultSet::class);
        $resultSetMock->method('getResults')->willReturn(array_map(static fn (array $hit): Result => new Result($hit), $hits));
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($invocationRule)
            ->method('search')
            ->with($this->callback($queryAssertion ?? static fn (): bool => true))
            ->willReturn($resultSetMock);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH, $searchClientMock);
    }
}
