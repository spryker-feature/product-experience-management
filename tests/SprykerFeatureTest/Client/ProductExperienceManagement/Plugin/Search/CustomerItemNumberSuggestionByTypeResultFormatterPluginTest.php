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
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;
use Spryker\Client\Storage\StorageClientInterface;
use Spryker\Client\Store\StoreClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\Search\CustomerItemNumberSuggestionByTypeResultFormatterPlugin;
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
 * @group CustomerItemNumberSuggestionByTypeResultFormatterPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberSuggestionByTypeResultFormatterPluginTest extends Unit
{
    protected const string FORMATTER_NAME = 'suggestionByType';

    protected const string TYPE_PRODUCT_ABSTRACT = 'product_abstract';

    protected const string TYPE_PRODUCT_CONCRETE = 'product_concrete';

    protected const string TYPE_CATEGORY = 'category';

    protected const string KEY_CUSTOMER_ITEM_NUMBER = 'customer_item_number';

    protected const int ID_COMPANY = 7;

    protected const string SEARCH_TEXT_PARAMETER = 'q';

    protected ProductExperienceManagementClientTester $tester;

    protected function _before(): void
    {
        $this->mockCompanyUserClient(null);
        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn('en_US');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE, $localeClientMock);
        $storeClientMock = $this->createMock(StoreClientInterface::class);
        $storeClientMock->method('getCurrentStore')->willReturn((new StoreTransfer())->setName('DE'));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORE, $storeClientMock);
    }

    public function testGetNameReturnsTheNameOfTheDecoratedFormatter(): void
    {
        // Act
        $name = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock([])))->getName();

        // Assert
        $this->assertSame(static::FORMATTER_NAME, $name);
    }

    public function testFormatResultAddsTheItemNumberToTheMatchedProductSuggestionsOnly(): void
    {
        // Arrange
        $suggestionsByType = [
            static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3], ['id_product_abstract' => 5]],
            static::TYPE_PRODUCT_CONCRETE => [['id_product_concrete' => 11]],
            static::TYPE_CATEGORY => [['name' => 'Cameras']],
        ];
        $resultSet = $this->createResultSet([
            static::TYPE_PRODUCT_ABSTRACT => [[$this->createMatchName('A-100', '004_12', 3)], []],
            static::TYPE_PRODUCT_CONCRETE => [[$this->createMatchName('A-100', '004_12', 3)]],
            static::TYPE_CATEGORY => [[]],
        ]);

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($resultSet);

        // Assert
        $expectedCustomerItemNumber = ['item_number' => 'A-100', 'sku' => '004_12', 'matched_length' => 3];
        $this->assertSame($expectedCustomerItemNumber, $result[static::TYPE_PRODUCT_ABSTRACT][0][static::KEY_CUSTOMER_ITEM_NUMBER]);
        $this->assertArrayNotHasKey(static::KEY_CUSTOMER_ITEM_NUMBER, $result[static::TYPE_PRODUCT_ABSTRACT][1]);
        $this->assertSame($expectedCustomerItemNumber, $result[static::TYPE_PRODUCT_CONCRETE][0][static::KEY_CUSTOMER_ITEM_NUMBER]);
        $this->assertSame($suggestionsByType[static::TYPE_CATEGORY], $result[static::TYPE_CATEGORY]);
        $this->assertSame(3, $result[static::TYPE_PRODUCT_ABSTRACT][0]['id_product_abstract']);
    }

    public function testFormatResultPrefersTheExactMatchWhenAProductMatchedSeveralItemNumbers(): void
    {
        // Arrange
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3]]];
        $resultSet = $this->createResultSet([
            static::TYPE_PRODUCT_ABSTRACT => [[
                $this->createMatchName('A-100', '003_12', 3),
                $this->createMatchName('A-1', '003_11', 3),
            ]],
        ]);

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame('A-1', $result[static::TYPE_PRODUCT_ABSTRACT][0][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
    }

    public function testFormatResultIgnoresNamedQueriesOfOtherFeaturesAndInvalidNames(): void
    {
        // Arrange
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3]]];
        $resultSet = $this->createResultSet([
            static::TYPE_PRODUCT_ABSTRACT => [['boost-by-label', 'customer_item_number:{not json', 'customer_item_number:{"item_number":"A-1"}']],
        ]);

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame($suggestionsByType, $result);
    }

    public function testFormatResultReturnsTheDecoratedResultWhenTheSearchResultIsNoElasticaResultSet(): void
    {
        // Arrange
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3]]];

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult(['hits' => []]);

        // Assert
        $this->assertSame($suggestionsByType, $result);
    }

    public function testFormatResultAddsTheOwnItemNumberOfTheVariantWhoseSkuWasSearchedToAProductFoundBySku(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockProductStorageClient($this->once(), [3 => ['003_11' => 11, '003_12' => 12]]);
        $this->mockSearchClient($this->once(), [$this->createIdSearchHit('c7|A-11', 11, '003_11'), $this->createIdSearchHit('c7|A-12', 12, '003_12')]);
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3]]];

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($this->createResultSet([static::TYPE_PRODUCT_ABSTRACT => [[]]]), [static::SEARCH_TEXT_PARAMETER => ' 003_12 ']);

        // Assert
        $this->assertSame(
            ['item_number' => 'A-12', 'sku' => '003_12', 'matched_length' => 0],
            $result[static::TYPE_PRODUCT_ABSTRACT][0][static::KEY_CUSTOMER_ITEM_NUMBER],
        );
    }

    public function testFormatResultAddsTheOwnItemNumberOfTheFirstVariantWithOneToAProductFoundByName(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockProductStorageClient($this->once(), [3 => ['003_10' => 10, '003_11' => 11, '003_12' => 12], 5 => ['005_1' => 51]]);
        $this->mockSearchClient($this->once(), [$this->createIdSearchHit('c7|A-12', 12, '003_12'), $this->createIdSearchHit('c7|A-11', 11, '003_11')]);
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3], ['id_product_abstract' => 5]]];

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($this->createResultSet([static::TYPE_PRODUCT_ABSTRACT => [[], []]]), [static::SEARCH_TEXT_PARAMETER => 'canon']);

        // Assert
        $this->assertSame('A-11', $result[static::TYPE_PRODUCT_ABSTRACT][0][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
        $this->assertArrayNotHasKey(static::KEY_CUSTOMER_ITEM_NUMBER, $result[static::TYPE_PRODUCT_ABSTRACT][1]);
    }

    public function testFormatResultAddsTheOwnItemNumberToAProductConcreteSuggestionAndLooksUpOnlyUnmatchedProducts(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockProductStorageClient($this->never(), []);
        $this->mockSearchClient($this->once(), [$this->createIdSearchHit('c7|B-21', 21, '021_1')], function (QueryInterface $query): bool {
            $this->assertSame(['customer_item_number:c7:21'], $query->getSearchQuery()->toArray()['query']['ids']['values']);

            return true;
        });
        $suggestionsByType = [static::TYPE_PRODUCT_CONCRETE => [['id_product' => 11], ['id_product' => 21]]];
        $resultSet = $this->createResultSet([static::TYPE_PRODUCT_CONCRETE => [[$this->createMatchName('A-1', '011_1', 3)], []]]);

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($resultSet, [static::SEARCH_TEXT_PARAMETER => 'a-1']);

        // Assert
        $this->assertSame('A-1', $result[static::TYPE_PRODUCT_CONCRETE][0][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
        $this->assertSame(['item_number' => 'B-21', 'sku' => '021_1', 'matched_length' => 0], $result[static::TYPE_PRODUCT_CONCRETE][1][static::KEY_CUSTOMER_ITEM_NUMBER]);
    }

    public function testFormatResultReadsNoOwnItemNumbersWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockStorageClient($this->never(), true);
        $this->mockProductStorageClient($this->never(), []);
        $this->mockSearchClient($this->never(), []);
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3]]];

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($this->createResultSet([static::TYPE_PRODUCT_ABSTRACT => [[]]]), [static::SEARCH_TEXT_PARAMETER => '003_12']);

        // Assert
        $this->assertSame($suggestionsByType, $result);
    }

    public function testFormatResultReadsNoProductDataWhenTheOwnerHasNoItemNumbers(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), false);
        $this->mockProductStorageClient($this->never(), []);
        $this->mockSearchClient($this->never(), []);
        $suggestionsByType = [static::TYPE_PRODUCT_ABSTRACT => [['id_product_abstract' => 3]]];

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($this->createResultSet([static::TYPE_PRODUCT_ABSTRACT => [[]]]), [static::SEARCH_TEXT_PARAMETER => '003_12']);

        // Assert
        $this->assertSame($suggestionsByType, $result);
    }

    public function testFormatResultsLooksUpTheOwnItemNumbersOfAllResultsWithOneSearchRequest(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockProductStorageClient($this->never(), []);
        $this->mockSearchClient($this->once(), [$this->createIdSearchHit('c7|B-21', 21, '021_1'), $this->createIdSearchHit('c7|B-22', 22, '022_1')], function (QueryInterface $query): bool {
            $this->assertEqualsCanonicalizing(['customer_item_number:c7:21', 'customer_item_number:c7:22'], $query->getSearchQuery()->toArray()['query']['ids']['values']);

            return true;
        });
        $suggestionByTypeFormatterMock = $this->createMock(ResultFormatterPluginInterface::class);
        $suggestionByTypeFormatterMock->method('getName')->willReturn(static::FORMATTER_NAME);
        $suggestionByTypeFormatterMock->method('formatResult')->willReturnOnConsecutiveCalls(
            [static::TYPE_PRODUCT_CONCRETE => [['id_product' => 21]]],
            [static::TYPE_PRODUCT_CONCRETE => [['id_product' => 11], ['id_product' => 22]]],
        );
        $searchResults = [
            'first' => $this->createResultSet([static::TYPE_PRODUCT_CONCRETE => [[]]]),
            'second' => $this->createResultSet([static::TYPE_PRODUCT_CONCRETE => [[$this->createMatchName('A-1', '011_1', 3)], []]]),
        ];

        // Act
        $results = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($suggestionByTypeFormatterMock))->formatResults($searchResults);

        // Assert
        $this->assertSame('B-21', $results['first'][static::TYPE_PRODUCT_CONCRETE][0][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
        $this->assertSame('A-1', $results['second'][static::TYPE_PRODUCT_CONCRETE][0][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
        $this->assertSame('B-22', $results['second'][static::TYPE_PRODUCT_CONCRETE][1][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
    }

    public function testFormatResultAddsTheOwnItemNumberOfTheCustomerGivenAsRequestParameterWithoutAClientSession(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockProductStorageClient($this->never(), []);
        $this->mockSearchClient($this->once(), [$this->createIdSearchHit('c7|B-21', 21, '021_1')]);
        $suggestionsByType = [static::TYPE_PRODUCT_CONCRETE => [['id_product' => 21]]];

        // Act
        $result = (new CustomerItemNumberSuggestionByTypeResultFormatterPlugin($this->createSuggestionByTypeFormatterMock($suggestionsByType)))
            ->formatResult($this->createResultSet([static::TYPE_PRODUCT_CONCRETE => [[]]]), [
                ProductExperienceManagementConfig::REQUEST_PARAMETER_CUSTOMER => (new CustomerTransfer())->setCompanyUserTransfer((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY)),
            ]);

        // Assert
        $this->assertSame('B-21', $result[static::TYPE_PRODUCT_CONCRETE][0][static::KEY_CUSTOMER_ITEM_NUMBER]['item_number']);
    }

    protected function mockCompanyUserClient(?CompanyUserTransfer $companyUserTransfer): void
    {
        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->method('findCompanyUser')->willReturn($companyUserTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);
    }

    protected function mockStorageClient(InvocationOrder $invocationRule, bool $hasOwnerFlag): void
    {
        $storageClientMock = $this->createMock(StorageClientInterface::class);
        $storageClientMock->expects($invocationRule)->method('get')->willReturn($hasOwnerFlag ? ['_timestamp' => 1.0] : null);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORAGE, $storageClientMock);
    }

    /**
     * @param array<int, array<string, int>> $productConcreteIdsBySkuByIdProductAbstract
     */
    protected function mockProductStorageClient(InvocationOrder $invocationRule, array $productConcreteIdsBySkuByIdProductAbstract): void
    {
        $productStorageData = [];

        foreach ($productConcreteIdsBySkuByIdProductAbstract as $idProductAbstract => $productConcreteIdsBySku) {
            $productStorageData[$idProductAbstract] = ['id_product_abstract' => $idProductAbstract, 'attribute_map' => ['product_concrete_ids' => $productConcreteIdsBySku]];
        }

        $productStorageClientMock = $this->createMock(ProductStorageClientInterface::class);
        $productStorageClientMock->expects($invocationRule)
            ->method('getBulkProductAbstractStorageDataByProductAbstractIdsForLocaleNameAndStore')
            ->willReturn($productStorageData);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_STORAGE, $productStorageClientMock);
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

    /**
     * @return array<string, mixed>
     */
    protected function createIdSearchHit(string $ownerNumber, int $idProductConcrete, string $sku): array
    {
        return [
            '_source' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER => $ownerNumber,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE => $idProductConcrete,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => 3,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU => $sku,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $suggestionsByType
     */
    protected function createSuggestionByTypeFormatterMock(array $suggestionsByType): ResultFormatterPluginInterface
    {
        $suggestionByTypeFormatterMock = $this->createMock(ResultFormatterPluginInterface::class);
        $suggestionByTypeFormatterMock->method('getName')->willReturn(static::FORMATTER_NAME);
        $suggestionByTypeFormatterMock->method('formatResult')->willReturn($suggestionsByType);

        return $suggestionByTypeFormatterMock;
    }

    /**
     * @param array<string, list<list<string>>> $matchNamesByType Matched query names of each top hit, per type.
     */
    protected function createResultSet(array $matchNamesByType): ResultSet
    {
        $buckets = [];

        foreach ($matchNamesByType as $type => $matchNamesOfHits) {
            $hits = [];

            foreach ($matchNamesOfHits as $matchNames) {
                $hits[] = $matchNames === [] ? ['_id' => uniqid()] : ['_id' => uniqid(), 'matched_queries' => $matchNames];
            }

            $buckets[] = ['key' => $type, 'top-hits' => ['hits' => ['hits' => $hits]]];
        }

        $resultSetMock = $this->createMock(ResultSet::class);
        $resultSetMock->method('getAggregations')->willReturn(['suggestion-by-type' => ['buckets' => $buckets]]);

        return $resultSetMock;
    }

    protected function createMatchName(string $itemNumber, string $sku, int $matchedLength): string
    {
        return 'customer_item_number:' . json_encode(['item_number' => $itemNumber, 'sku' => $sku, 'matched_length' => $matchedLength], JSON_THROW_ON_ERROR);
    }
}
