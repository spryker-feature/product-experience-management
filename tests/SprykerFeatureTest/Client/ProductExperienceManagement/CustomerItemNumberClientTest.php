<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement;

use Codeception\Test\Unit;
use Elastica\Exception\Connection\HttpException;
use Elastica\Result;
use Elastica\ResultSet;
use Exception;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchElasticsearch\Exception\SearchResponseException;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\SearchContextAwareQueryInterface;
use Spryker\Client\Storage\StorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group ProductExperienceManagement
 * @group CustomerItemNumberClientTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberClientTest extends Unit
{
    protected const int ID_COMPANY = 7;

    protected const int ID_COMPANY_BUSINESS_UNIT = 5;

    protected const int ID_CUSTOMER = 9;

    protected const int ID_PRODUCT_CONCRETE_MAPPED = 11;

    protected const int ID_PRODUCT_CONCRETE_NOT_MAPPED = 12;

    protected const int ID_PRODUCT_ABSTRACT = 3;

    protected const string SKU = '003_11';

    protected const string STORE_NAME = 'AT';

    protected ProductExperienceManagementClientTester $tester;

    /**
     * @dataProvider ownerLevelDataProvider
     */
    public function testGetCustomerItemNumberCollectionReturnsItemNumbersOfOwnerOfGivenCompanyUser(string $ownerLevel, string $expectedOwnerKey): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $this->mockStorageClient($this->once(), ['customer_item_number:' . $expectedOwnerKey => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit($expectedOwnerKey . '|A-1|b', static::ID_PRODUCT_CONCRETE_MAPPED),
        ], function (QueryInterface $query) use ($expectedOwnerKey): bool {
                $this->assertSame(
                    [
                        sprintf('customer_item_number:' . ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_KEY_SUFFIX_PATTERN, $expectedOwnerKey, static::ID_PRODUCT_CONCRETE_MAPPED),
                        sprintf('customer_item_number:' . ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_KEY_SUFFIX_PATTERN, $expectedOwnerKey, static::ID_PRODUCT_CONCRETE_NOT_MAPPED),
                    ],
                    $query->getSearchQuery()->toArray()['query']['ids']['values'],
                );

                return true;
        });

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createCriteria());

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $customerItemNumberTransfer = $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0);
        $this->assertSame($expectedOwnerKey, $customerItemNumberTransfer->getOwnerKey());
        $this->assertSame('A-1|b', $customerItemNumberTransfer->getItemNumber());
        $this->assertSame(static::ID_PRODUCT_CONCRETE_MAPPED, $customerItemNumberTransfer->getIdProductConcrete());
        $this->assertSame(static::ID_PRODUCT_ABSTRACT, $customerItemNumberTransfer->getIdProductAbstract());
        $this->assertSame(static::SKU, $customerItemNumberTransfer->getSku());
    }

    /**
     * @return array<string, array{string, string}>
     */
    protected function ownerLevelDataProvider(): array
    {
        return [
            'company' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY, 'c7'],
            'company business unit' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT, 'bu5'],
            'customer' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER, 'c7-cu9'],
        ];
    }

    public function testGetCustomerItemNumberCollectionIgnoresOwnerConditionsOfTheCaller(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [], function (QueryInterface $query): bool {
            foreach ($query->getSearchQuery()->toArray()['query']['ids']['values'] as $documentId) {
                $this->assertStringStartsWith('customer_item_number:c7:', $documentId);
            }

                return true;
        });
        $customerItemNumberCriteriaTransfer = $this->createCriteria();
        $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditionsOrFail()
            ->addOwnerKey('c999')
            ->setIdCompanyUser(999);

        // Act
        $this->tester->getClient()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);
    }

    public function testGetCustomerItemNumberCollectionDropsDocumentsOfAnotherOwner(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c8|A-1', static::ID_PRODUCT_CONCRETE_MAPPED)]);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createCriteria());

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionUsesIndexOfGivenStore(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [], function (QueryInterface $query): bool {
                $this->assertInstanceOf(SearchContextAwareQueryInterface::class, $query);
                $this->assertSame(static::STORE_NAME, $query->getSearchContext()->getStoreName());
                $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER, $query->getSearchContext()->getSourceIdentifier());

                return true;
        });
        $customerItemNumberCriteriaTransfer = $this->createCriteria();
        $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditionsOrFail()->setStoreName(static::STORE_NAME);

        // Act
        $this->tester->getClient()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);
    }

    public function testGetCustomerItemNumberCollectionUsesCurrentStoreWhenGivenStoreNameIsEmpty(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [], function (QueryInterface $query): bool {
                $this->assertInstanceOf(SearchContextAwareQueryInterface::class, $query);
                $this->assertNull($query->getSearchContext()->getStoreName());

                return true;
        });
        $customerItemNumberCriteriaTransfer = $this->createCriteria();
        $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditionsOrFail()->setStoreName('');

        // Act
        $this->tester->getClient()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);
    }

    public function testGetCustomerItemNumberCollectionDoesNotSearchWhenOwnerHasNoFlag(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), []);
        $this->mockSearchClient($this->never(), []);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createCriteria());

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionReadsNothingWithoutCompanyUser(): void
    {
        // Arrange
        $this->mockStorageClient($this->never(), []);
        $this->mockSearchClient($this->never(), []);
        $customerItemNumberCriteriaTransfer = $this->createCriteria();
        $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditionsOrFail()->setCompanyUser(null);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionReadsNothingWithoutProductConcreteIdsAndItemNumbers(): void
    {
        // Arrange
        $this->mockStorageClient($this->never(), []);
        $this->mockSearchClient($this->never(), []);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(new CustomerItemNumberConditionsTransfer()),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionReadsNothingWhenOwnerKeyCannotBeBuilt(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT);
        $this->mockStorageClient($this->never(), []);
        $this->mockSearchClient($this->never(), []);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createCriteria($this->createCompanyUserTransfer()->setFkCompanyBusinessUnit(null)));

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionFindsItemNumbersEqualToGivenItemNumbersWithOneRequest(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_MAPPED),
        ], function (QueryInterface $query): bool {
            $searchQuery = $query->getSearchQuery()->toArray();
            $this->assertSame(
                ['c7|a-1', 'c7|b-2'],
                $searchQuery['query']['terms'][ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER],
            );
            $this->assertSame(2, $searchQuery['size']);

            return true;
        });

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection(
            $this->createItemNumberCriteria([' A-1 ', 'b-2', 'a-1', '', str_repeat('x', ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH + 1)]),
        );

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame('A-1', $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
    }

    public function testGetCustomerItemNumberCollectionByItemNumbersDropsDocumentsOfAnotherOwner(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c8|A-1', static::ID_PRODUCT_CONCRETE_MAPPED)]);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createItemNumberCriteria(['A-1']));

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionByItemNumbersReadsNothingWithoutSearchableItemNumber(): void
    {
        // Arrange
        $this->mockStorageClient($this->never(), []);
        $this->mockSearchClient($this->never(), []);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createItemNumberCriteria([' ']));

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    public function testGetCustomerItemNumberCollectionByProductConcreteIdsAndItemNumbersReturnsItemsThatMatchBoth(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_MAPPED),
            $this->createSearchHit('c7|B-2', static::ID_PRODUCT_CONCRETE_NOT_MAPPED),
        ]);
        $customerItemNumberCriteriaTransfer = $this->createCriteria();
        $customerItemNumberCriteriaTransfer->getCustomerItemNumberConditionsOrFail()->addItemNumber('a-1');

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame(static::ID_PRODUCT_CONCRETE_MAPPED, $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getIdProductConcrete());
    }

    /**
     * @param list<string> $itemNumbers
     */
    protected function createItemNumberCriteria(array $itemNumbers): CustomerItemNumberCriteriaTransfer
    {
        return (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
            (new CustomerItemNumberConditionsTransfer())
                ->setCompanyUser($this->createCompanyUserTransfer())
                ->setItemNumbers($itemNumbers),
        );
    }

    /**
     * @dataProvider searchExceptionDataProvider
     */
    public function testGetCustomerItemNumberCollectionReturnsAnEmptyCollectionWhenTheSearchRequestFails(Exception $exception): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), ['customer_item_number:c7' => ['_timestamp' => 1.0]]);
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($this->once())->method('search')->willThrowException($exception);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getClient()->getCustomerItemNumberCollection($this->createCriteria());

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    /**
     * @return array<string, array{\Exception}>
     */
    protected function searchExceptionDataProvider(): array
    {
        return [
            'search response exception' => [new SearchResponseException('failed')],
            'elastica exception' => [new HttpException(7)],
        ];
    }

    protected function createCriteria(?CompanyUserTransfer $companyUserTransfer = null): CustomerItemNumberCriteriaTransfer
    {
        return (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
            (new CustomerItemNumberConditionsTransfer())
                ->setCompanyUser($companyUserTransfer ?? $this->createCompanyUserTransfer())
                ->addIdProductConcrete(static::ID_PRODUCT_CONCRETE_MAPPED)
                ->addIdProductConcrete(static::ID_PRODUCT_CONCRETE_NOT_MAPPED)
                ->addIdProductConcrete(static::ID_PRODUCT_CONCRETE_MAPPED),
        );
    }

    protected function createCompanyUserTransfer(): CompanyUserTransfer
    {
        return (new CompanyUserTransfer())
            ->setFkCompany(static::ID_COMPANY)
            ->setFkCompanyBusinessUnit(static::ID_COMPANY_BUSINESS_UNIT)
            ->setFkCustomer(static::ID_CUSTOMER);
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
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => static::ID_PRODUCT_ABSTRACT,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU => static::SKU,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $storageData
     */
    protected function mockStorageClient(object $invocationRule, array $storageData): void
    {
        $storageClientMock = $this->createMock(StorageClientInterface::class);
        $storageClientMock->expects($invocationRule)
            ->method('get')
            ->willReturnCallback(static fn (string $key): mixed => $storageData[$key] ?? null);

        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORAGE, $storageClientMock);
    }

    /**
     * @param list<array<string, mixed>> $hits
     * @param (callable(\Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface): bool)|null $queryAssertion
     */
    protected function mockSearchClient(object $invocationRule, array $hits, ?callable $queryAssertion = null): void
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
