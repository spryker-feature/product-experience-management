<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement\Plugin\Search;

use Codeception\Test\Unit;
use Elastica\Result;
use Elastica\ResultSet;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\ProductConcretePageSearchTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;
use Spryker\Client\Storage\StorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\Search\CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin;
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
 * @group Search
 * @group CustomerItemNumberProductConcreteCatalogSearchResultFormatterPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberProductConcreteCatalogSearchResultFormatterPluginTest extends Unit
{
    protected const string FORMATTER_NAME = 'ProductConcreteCatalogSearchResultFormatterPlugin';

    protected ProductExperienceManagementClientTester $tester;

    protected function _before(): void
    {
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(7));
        $this->mockStorageClient($this->any());
        $this->mockSearchClient($this->any(), []);
    }

    public function testGetNameReturnsTheNameOfTheDecoratedFormatter(): void
    {
        // Act
        $name = (new CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin($this->createFormatterMock([])))->getName();

        // Assert
        $this->assertSame(static::FORMATTER_NAME, $name);
    }

    public function testFormatResultSetsTheMatchedItemNumberOnTheProductConcreteOfTheSameHitPosition(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([
            ['other-query', $this->createMatchName('A-10', 3)],
            [],
            [$this->createMatchName('A-1', 3)],
        ]);
        $productConcretePageSearchTransfers = [new ProductConcretePageSearchTransfer(), new ProductConcretePageSearchTransfer(), new ProductConcretePageSearchTransfer()];

        // Act
        $result = (new CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin($this->createFormatterMock($productConcretePageSearchTransfers)))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame('A-10', $result[0]->getCustomerItemNumber());
        $this->assertNull($result[1]->getCustomerItemNumber());
        $this->assertSame('A-1', $result[2]->getCustomerItemNumber());
    }

    public function testFormatResultSetsTheOwnItemNumberOnAProductThatNoItemNumberMatched(): void
    {
        // Arrange
        $this->mockSearchClient($this->once(), [$this->createIdSearchHit('c7|B-5', 5)], function (QueryInterface $query): bool {
            $this->assertSame(['customer_item_number:c7:5', 'customer_item_number:c7:6'], $query->getSearchQuery()->toArray()['query']['ids']['values']);

            return true;
        });
        $resultSet = $this->createResultSet([[$this->createMatchName('A-1', 3)], [], []]);
        $productConcretePageSearchTransfers = [
            (new ProductConcretePageSearchTransfer())->setFkProduct(4),
            (new ProductConcretePageSearchTransfer())->setFkProduct(5),
            (new ProductConcretePageSearchTransfer())->setFkProduct(6),
        ];

        // Act
        $result = (new CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin($this->createFormatterMock($productConcretePageSearchTransfers)))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame('A-1', $result[0]->getCustomerItemNumber());
        $this->assertSame('B-5', $result[1]->getCustomerItemNumber());
        $this->assertNull($result[2]->getCustomerItemNumber());
    }

    public function testFormatResultReadsNoItemNumbersWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->never());
        $this->mockSearchClient($this->never(), []);

        // Act
        $result = (new CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin(
            $this->createFormatterMock([(new ProductConcretePageSearchTransfer())->setFkProduct(5)]),
        ))->formatResult($this->createResultSet([[]]));

        // Assert
        $this->assertNull($result[0]->getCustomerItemNumber());
    }

    public function testFormatResultReturnsTheDecoratedResultWhenTheSearchResultIsNoResultSet(): void
    {
        // Act
        $result = (new CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin($this->createFormatterMock(['formatted'])))
            ->formatResult([]);

        // Assert
        $this->assertSame(['formatted'], $result);
    }

    /**
     * @param array<mixed> $formattedResult
     */
    protected function createFormatterMock(array $formattedResult): ResultFormatterPluginInterface
    {
        $formatterMock = $this->createMock(ResultFormatterPluginInterface::class);
        $formatterMock->method('getName')->willReturn(static::FORMATTER_NAME);
        $formatterMock->method('formatResult')->willReturn($formattedResult);

        return $formatterMock;
    }

    /**
     * @param list<list<string>> $matchedQueriesPerHit
     * @param list<array<string, mixed>> $hits Raw hits; when given, `$matchedQueriesPerHit` is not used.
     */
    protected function createResultSet(array $matchedQueriesPerHit, array $hits = []): ResultSet
    {
        $resultSetMock = $this->createMock(ResultSet::class);
        $resultSetMock->method('getResults')->willReturn(array_map(
            static fn (array $hit): Result => new Result($hit),
            $hits ?: array_map(static fn (array $matchedQueries): array => ['_source' => [], 'matched_queries' => $matchedQueries], $matchedQueriesPerHit),
        ));

        return $resultSetMock;
    }

    protected function createMatchName(string $itemNumber, int $matchedLength): string
    {
        return 'customer_item_number:' . json_encode(['item_number' => $itemNumber, 'sku' => 'sku-' . $itemNumber, 'matched_length' => $matchedLength], JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createIdSearchHit(string $ownerNumber, int $idProductConcrete): array
    {
        return [
            '_source' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER => $ownerNumber,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE => $idProductConcrete,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => 1,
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
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($invocationRule)
            ->method('search')
            ->with($this->callback($queryAssertion ?? static fn (): bool => true))
            ->willReturn($this->createResultSet([], $hits));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH, $searchClientMock);
    }
}
