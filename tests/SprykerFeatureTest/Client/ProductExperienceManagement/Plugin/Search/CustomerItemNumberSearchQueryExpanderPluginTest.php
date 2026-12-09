<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement\Plugin\Search;

use Codeception\Test\Unit;
use Elastica\Exception\InvalidException;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\MatchQuery;
use Elastica\Query\MultiMatch;
use Elastica\Result;
use Elastica\ResultSet;
use Exception;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchElasticsearch\Exception\SearchResponseException;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\SearchContextAwareQueryInterface;
use Spryker\Client\Storage\StorageClientInterface;
use Spryker\Client\Store\StoreClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\Search\CustomerItemNumberSearchQueryExpanderPlugin;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementConfig as ProductExperienceManagementClientConfig;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory;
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
 * @group CustomerItemNumberSearchQueryExpanderPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberSearchQueryExpanderPluginTest extends Unit
{
    protected const int ID_COMPANY = 7;

    protected const string OWNER_KEY = 'c7';

    protected const string OWNER_FLAG_KEY = 'customer_item_number:c7';

    protected const string STORE_NAME = 'DE';

    protected const string LOCALE_NAME = 'en_US';

    protected const string SEARCH_TEXT = ' a-1 ';

    protected const string FIELD_TYPE = 'type';

    protected const string TYPE_PRODUCT_ABSTRACT = 'product_abstract';

    protected const string NAME_PREFIX = 'customer_item_number:';

    protected const int DEFAULT_PREFIX_MATCH_LIMIT = 20;

    protected ProductExperienceManagementClientTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $storeClientMock = $this->createMock(StoreClientInterface::class);
        $storeClientMock->method('getCurrentStore')->willReturn((new StoreTransfer())->setName(static::STORE_NAME));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORE, $storeClientMock);

        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn(static::LOCALE_NAME);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE, $localeClientMock);

        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
    }

    public function testExpandQueryBoostsTheExactMatchAboveThePrefixMatchesAndKeepsTheFullTextQuery(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-100', 12, 4, '004_12'),
            $this->createSearchHit('c7|A-1', 11, 3, '003_11'),
        ]);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $mustQueries = $expandedSearchQuery->getSearchQuery()->toArray()['query']['bool']['must'];
        $this->assertSame([static::FIELD_TYPE => static::TYPE_PRODUCT_ABSTRACT], $mustQueries[1]['match']);
        $fullTextOrCustomerItemNumberQuery = $mustQueries[0]['bool'];
        $this->assertSame(1, $fullTextOrCustomerItemNumberQuery['minimum_should_match']);
        $this->assertSame(static::SEARCH_TEXT, $fullTextOrCustomerItemNumberQuery['should'][0]['multi_match']['query']);

        $prefixMatchQuery = $fullTextOrCustomerItemNumberQuery['should'][2]['constant_score'];
        $this->assertSame(['product_abstract:de:en_us:4', 'product_concrete:de:en_us:12'], $prefixMatchQuery['filter']['ids']['values']);
        $this->assertSame(['item_number' => 'A-100', 'sku' => '004_12', 'matched_length' => 3], $this->decodeMatchName($prefixMatchQuery['_name']));

        $exactMatchQuery = $fullTextOrCustomerItemNumberQuery['should'][1]['constant_score'];
        $this->assertSame(['product_abstract:de:en_us:3', 'product_concrete:de:en_us:11'], $exactMatchQuery['filter']['ids']['values']);
        $this->assertSame(['item_number' => 'A-1', 'sku' => '003_11', 'matched_length' => 3], $this->decodeMatchName($exactMatchQuery['_name']));
        $this->assertGreaterThan($prefixMatchQuery['boost'], $exactMatchQuery['boost']);
    }

    public function testExpandQuerySearchesTheCompactLowercasedTextOfTheOwnerInTheCustomerItemNumberIndex(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [], function (QueryInterface $query): bool {
            $this->assertInstanceOf(SearchContextAwareQueryInterface::class, $query);
            $this->assertSame(
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER,
                $query->getSearchContext()->getSourceIdentifier(),
            );
            $searchQuery = $query->getSearchQuery()->toArray();
            $this->assertSame('c7|a1', $searchQuery['query']['bool']['should'][0]['term']['oc']['value']);
            $this->assertSame('c7|a1', $searchQuery['query']['bool']['should'][1]['prefix']['oc']['value']);
            $this->assertSame(static::DEFAULT_PREFIX_MATCH_LIMIT + 1, $searchQuery['size']);

            return true;
        });

        // Act
        (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($this->createSearchQuery(static::SEARCH_TEXT));
    }

    /**
     * @dataProvider prefixMatchLimitDataProvider
     */
    public function testExpandQueryRequestsTheExactMatchPlusTheConfiguredPrefixMatchLimit(int $prefixMatchLimit, int $expectedSize): void
    {
        // Arrange
        $configMock = $this->createMock(ProductExperienceManagementClientConfig::class);
        $configMock->method('getCustomerItemNumberSearchPrefixMatchLimit')->willReturn($prefixMatchLimit);
        $configMock->method('getCustomerItemNumberSearchPrefixMinLength')->willReturn(2);
        $factory = new ProductExperienceManagementFactory();
        $factory->setConfig($configMock);
        $customerItemNumberSearchQueryExpanderPlugin = new CustomerItemNumberSearchQueryExpanderPlugin();
        $customerItemNumberSearchQueryExpanderPlugin->setFactory($factory);
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [], function (QueryInterface $query) use ($expectedSize): bool {
            $this->assertSame($expectedSize, $query->getSearchQuery()->toArray()['size']);

            return true;
        });

        // Act
        $customerItemNumberSearchQueryExpanderPlugin->expandQuery($this->createSearchQuery(static::SEARCH_TEXT));
    }

    /**
     * @return array<string, array{int, int}>
     */
    protected function prefixMatchLimitDataProvider(): array
    {
        return [
            'small limit' => [2, 3],
            'zero is used as one' => [0, 2],
        ];
    }

    public function testExpandQueryBoostsTheMatchOfTheCustomerGivenAsRequestParameterWithoutAClientSession(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c7|A-1', 11, 3, '003_11')]);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);
        $requestParameters = [ProductExperienceManagementConfig::REQUEST_PARAMETER_CUSTOMER => (new CustomerTransfer())->setCompanyUserTransfer((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY))];

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery, $requestParameters);

        // Assert
        $fullTextOrCustomerItemNumberQuery = $expandedSearchQuery->getSearchQuery()->toArray()['query']['bool']['must'][0]['bool'];
        $exactMatchQuery = $fullTextOrCustomerItemNumberQuery['should'][1]['constant_score'];
        $this->assertSame(['product_abstract:de:en_us:3', 'product_concrete:de:en_us:11'], $exactMatchQuery['filter']['ids']['values']);
    }

    public function testExpandQueryDoesNotChangeTheQueryWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), []);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    public function testExpandQueryDoesNotSearchTheItemNumbersWhenTheOwnerHasNone(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), false);
        $this->mockSearchClient($this->never(), []);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    public function testExpandQueryDoesNotChangeAQueryWithoutFullTextSearch(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), []);
        $boolQuery = (new BoolQuery())->addMust((new MatchQuery())->setField(static::FIELD_TYPE, static::TYPE_PRODUCT_ABSTRACT));
        $searchQuery = $this->createQueryPlugin(new Query($boolQuery));
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    public function testExpandQueryDoesNotChangeAQueryWithABlankSearchText(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), []);
        $searchQuery = $this->createSearchQuery('   ');
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    public function testExpandQueryDoesNotChangeTheQueryWhenNoItemNumberMatches(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), []);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    public function testExpandQueryIgnoresItemNumbersOfAnotherOwner(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c70|A-1', 11, 3, '003_11')]);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    /**
     * @dataProvider searchExceptionDataProvider
     */
    public function testExpandQueryRunsTheNormalSearchWhenTheItemNumberSearchFails(Exception $exception): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($this->once())->method('multiSearch')->willThrowException($exception);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH, $searchClientMock);
        $searchQuery = $this->createSearchQuery(static::SEARCH_TEXT);
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    /**
     * @return array<string, array{\Exception}>
     */
    protected function searchExceptionDataProvider(): array
    {
        return [
            'search response error' => [new SearchResponseException('The index is missing.')],
            'Elastica error' => [new InvalidException('The connection failed.')],
        ];
    }

    public function testExpandQueryBoostsNoMoreThanThePrefixLimitWhenThereIsNoExactMatch(): void
    {
        // Arrange
        $customerItemNumberSearchQueryExpanderPlugin = $this->createPluginWithPrefixMatchLimit(2);
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-10', 10, 1, '001_10'),
            $this->createSearchHit('c7|A-11', 11, 1, '001_11'),
            $this->createSearchHit('c7|A-12', 12, 1, '001_12'),
        ]);

        // Act
        $expandedSearchQuery = $customerItemNumberSearchQueryExpanderPlugin->expandQuery($this->createSearchQuery(static::SEARCH_TEXT));

        // Assert
        $shouldQueries = $expandedSearchQuery->getSearchQuery()->toArray()['query']['bool']['must'][0]['bool']['should'];
        $this->assertCount(3, $shouldQueries);
    }

    public function testExpandQueryKeepsTheExactMatchNextToThePrefixLimit(): void
    {
        // Arrange
        $customerItemNumberSearchQueryExpanderPlugin = $this->createPluginWithPrefixMatchLimit(2);
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-1', 9, 1, '001_9'),
            $this->createSearchHit('c7|A-10', 10, 1, '001_10'),
            $this->createSearchHit('c7|A-11', 11, 1, '001_11'),
        ]);

        // Act
        $expandedSearchQuery = $customerItemNumberSearchQueryExpanderPlugin->expandQuery($this->createSearchQuery(static::SEARCH_TEXT));

        // Assert
        $shouldQueries = $expandedSearchQuery->getSearchQuery()->toArray()['query']['bool']['must'][0]['bool']['should'];
        $this->assertCount(4, $shouldQueries);
    }

    public function testExpandQueryMatchesTheItemNumberWhenTheTextHasASpaceInsteadOfTheDash(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|ACME-1002', 12, 4, '012_1'),
            $this->createSearchHit('c7|ACME-10020', 13, 5, '013_1'),
        ], function (QueryInterface $query): bool {
            $searchQuery = $query->getSearchQuery()->toArray();
            $this->assertSame('c7|acme1002', $searchQuery['query']['bool']['should'][0]['term']['oc']['value']);

            return true;
        });

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($this->createSearchQuery('ACME 1002'));

        // Assert
        $shouldQueries = $expandedSearchQuery->getSearchQuery()->toArray()['query']['bool']['must'][0]['bool']['should'];
        $this->assertCount(3, $shouldQueries);
        $exactMatchQuery = $shouldQueries[1]['constant_score'];
        $this->assertSame(['item_number' => 'ACME-1002', 'sku' => '012_1', 'matched_length' => 9], $this->decodeMatchName($exactMatchQuery['_name']));
        $prefixMatchQuery = $shouldQueries[2]['constant_score'];
        $this->assertSame(['item_number' => 'ACME-10020', 'sku' => '013_1', 'matched_length' => 9], $this->decodeMatchName($prefixMatchQuery['_name']));
        $this->assertGreaterThan($prefixMatchQuery['boost'], $exactMatchQuery['boost']);
    }

    public function testExpandQueryCountsOnlyTheMatchedCharactersOfTheItemNumberWhenThePrefixHasASpace(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c7|ACME-1002', 12, 4, '012_1')]);

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($this->createSearchQuery('acme 10'));

        // Assert
        $prefixMatchQuery = $expandedSearchQuery->getSearchQuery()->toArray()['query']['bool']['must'][0]['bool']['should'][1]['constant_score'];
        $this->assertSame(7, $this->decodeMatchName($prefixMatchQuery['_name'])['matched_length']);
    }

    public function testExpandQueryDoesNotSearchTheItemNumbersWhenTheTextHasOnlySeparators(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), []);
        $searchQuery = $this->createSearchQuery(' - . ');

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($searchQuery, $expandedSearchQuery);
    }

    public function testExpandQueryLooksOnlyForTheExactItemNumberWhenTheTextIsShorterThanThePrefixMinLength(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->once(), [], function (QueryInterface $query): bool {
            $searchQuery = $query->getSearchQuery()->toArray();
            $this->assertCount(1, $searchQuery['query']['bool']['should']);
            $this->assertSame('c7|a', $searchQuery['query']['bool']['should'][0]['term']['oc']['value']);
            $this->assertSame(1, $searchQuery['size']);

            return true;
        });

        // Act
        (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($this->createSearchQuery(' A '));
    }

    public function testExpandQueryDoesNotLookUpATextLongerThanTheMaxItemNumberLength(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->never(), true);
        $this->mockMultiSearchClient($this->never(), []);
        $searchQuery = $this->createSearchQuery(str_repeat('a', ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH + 1));
        $expectedQuery = $searchQuery->getSearchQuery()->toArray();

        // Act
        $expandedSearchQuery = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQuery($searchQuery);

        // Assert
        $this->assertSame($expectedQuery, $expandedSearchQuery->getSearchQuery()->toArray());
    }

    public function testExpandQueriesLooksUpAllTextsOfAMultiSearchWithOneFlagReadAndOneSearchRequest(): void
    {
        // Arrange
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $this->mockStorageClient($this->once(), true);
        $this->mockMultiSearchClient(
            $this->once(),
            [
                [$this->createSearchHit('c7|A-1', 11, 3, '003_11')],
                [],
            ],
            function (array $searchQueries): bool {
                $this->assertCount(2, $searchQueries);

                return true;
            },
        );
        $searchQueries = [
            'first' => $this->createSearchQuery('a-1'),
            'second' => $this->createSearchQuery('canon'),
            'third' => $this->createSearchQuery(' A-1 '),
        ];
        $expectedSecondQuery = $searchQueries['second']->getSearchQuery()->toArray();

        // Act
        $expandedSearchQueries = (new CustomerItemNumberSearchQueryExpanderPlugin())->expandQueries($searchQueries);

        // Assert
        $this->assertSame(['first', 'second', 'third'], array_keys($expandedSearchQueries));
        $this->assertArrayHasKey('bool', $expandedSearchQueries['first']->getSearchQuery()->toArray()['query']['bool']['must'][0]);
        $this->assertSame($expectedSecondQuery, $expandedSearchQueries['second']->getSearchQuery()->toArray());
        $this->assertArrayHasKey('bool', $expandedSearchQueries['third']->getSearchQuery()->toArray()['query']['bool']['must'][0]);
    }

    protected function createPluginWithPrefixMatchLimit(int $prefixMatchLimit): CustomerItemNumberSearchQueryExpanderPlugin
    {
        $configMock = $this->createMock(ProductExperienceManagementClientConfig::class);
        $configMock->method('getCustomerItemNumberSearchPrefixMatchLimit')->willReturn($prefixMatchLimit);
        $configMock->method('getCustomerItemNumberSearchPrefixMinLength')->willReturn(2);
        $factory = new ProductExperienceManagementFactory();
        $factory->setConfig($configMock);
        $customerItemNumberSearchQueryExpanderPlugin = new CustomerItemNumberSearchQueryExpanderPlugin();
        $customerItemNumberSearchQueryExpanderPlugin->setFactory($factory);

        return $customerItemNumberSearchQueryExpanderPlugin;
    }

    protected function createSearchQuery(string $searchText): QueryInterface
    {
        $boolQuery = (new BoolQuery())
            ->addMust((new MultiMatch())->setFields(['full-text'])->setQuery($searchText))
            ->addMust((new MatchQuery())->setField(static::FIELD_TYPE, static::TYPE_PRODUCT_ABSTRACT));

        return $this->createQueryPlugin(new Query($boolQuery));
    }

    protected function createQueryPlugin(Query $query): QueryInterface
    {
        return new class ($query) implements QueryInterface {
            public function __construct(protected Query $query)
            {
            }

            public function getSearchQuery(): Query
            {
                return $this->query;
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function createSearchHit(string $ownerNumber, int $idProductConcrete, int $idProductAbstract, string $sku): array
    {
        return [
            '_source' => [
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER => $ownerNumber,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE => $idProductConcrete,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT => $idProductAbstract,
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU => $sku,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeMatchName(string $matchName): array
    {
        $this->assertStringStartsWith(static::NAME_PREFIX, $matchName);

        return json_decode(substr($matchName, strlen(static::NAME_PREFIX)), true, 512, JSON_THROW_ON_ERROR);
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
        $storageClientMock->expects($invocationRule)
            ->method('get')
            ->with(static::OWNER_FLAG_KEY)
            ->willReturn($hasOwnerFlag ? ['_timestamp' => 1.0] : null);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORAGE, $storageClientMock);
    }

    /**
     * @param list<array<string, mixed>> $hits
     * @param (callable(\Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface): bool)|null $queryAssertion
     */
    protected function mockSearchClient(InvocationOrder $invocationRule, array $hits, ?callable $queryAssertion = null): void
    {
        $this->mockMultiSearchClient($invocationRule, [$hits], $queryAssertion === null ? null : static fn (array $searchQueries): bool => $queryAssertion(reset($searchQueries)));
    }

    /**
     * @param list<list<array<string, mixed>>> $hitsPerQuery Hits of each mapping query, in the order of the queries.
     * @param (callable(array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface>): bool)|null $queriesAssertion
     */
    protected function mockMultiSearchClient(InvocationOrder $invocationRule, array $hitsPerQuery, ?callable $queriesAssertion = null): void
    {
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($invocationRule)
            ->method('multiSearch')
            ->with($this->callback($queriesAssertion ?? static fn (): bool => true))
            ->willReturnCallback(function (array $searchQueries) use ($hitsPerQuery): array {
                $resultSets = [];

                foreach (array_keys($searchQueries) as $position => $searchQueryKey) {
                    $resultSetMock = $this->createMock(ResultSet::class);
                    $resultSetMock->method('getResults')->willReturn(array_map(static fn (array $hit): Result => new Result($hit), $hitsPerQuery[$position] ?? []));
                    $resultSets[$searchQueryKey] = $resultSetMock;
                }

                return $resultSets;
            });
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH, $searchClientMock);
    }
}
