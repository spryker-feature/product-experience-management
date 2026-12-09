<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement\Plugin\Catalog;

use Codeception\Test\Unit;
use Elastica\Result;
use Elastica\ResultSet;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer;
use Generated\Shared\Transfer\ProductConcretePageSearchTransfer;
use Generated\Shared\Transfer\ProductViewTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchPluginInterface;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\Storage\StorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\Catalog\CustomerItemNumberProductConcreteStorageSearchPlugin;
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
 * @group Catalog
 * @group CustomerItemNumberProductConcreteStorageSearchPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberProductConcreteStorageSearchPluginTest extends Unit
{
    protected const string RESULT_KEY = 'ProductConcreteCatalogSearchResultFormatterPlugin';

    protected const string OWNER_FLAG_KEY = 'customer_item_number:c7';

    protected const string LOCALE_NAME = 'en_US';

    protected const int ID_COMPANY = 7;

    protected const int ID_PRODUCT_CONCRETE_EXACT = 21;

    protected const int ID_PRODUCT_CONCRETE_PREFIX = 22;

    protected const int ID_PRODUCT_CONCRETE_SKU = 23;

    protected const int ID_PRODUCT_CONCRETE_PREFIX_SECOND = 24;

    protected const int ID_PRODUCT_ABSTRACT = 2;

    protected ProductExperienceManagementClientTester $tester;

    protected function _before(): void
    {
        $this->mockCompanyUserClient((new CompanyUserTransfer())->setFkCompany(static::ID_COMPANY));
        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn(static::LOCALE_NAME);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE, $localeClientMock);
    }

    public function testSearchProductConcretesPutsTheItemNumberMatchesBeforeTheSkuMatch(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-10', static::ID_PRODUCT_CONCRETE_PREFIX),
            $this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_EXACT),
        ]);
        $this->mockProductStorageClient($this->once(), [static::ID_PRODUCT_CONCRETE_EXACT, static::ID_PRODUCT_CONCRETE_PREFIX]);

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU, static::ID_PRODUCT_CONCRETE_EXACT])
            ->searchProductConcretes($this->createCriteria(' a-1 '));

        // Assert
        $productConcretePageSearchTransfers = $result[static::RESULT_KEY];
        $this->assertSame(
            [static::ID_PRODUCT_CONCRETE_EXACT, static::ID_PRODUCT_CONCRETE_PREFIX, static::ID_PRODUCT_CONCRETE_SKU],
            array_map(static fn (ProductConcretePageSearchTransfer $transfer): ?int => $transfer->getFkProduct(), $productConcretePageSearchTransfers),
        );
        $this->assertSame('A-1', $productConcretePageSearchTransfers[0]->getCustomerItemNumber());
        $this->assertSame('A-10', $productConcretePageSearchTransfers[1]->getCustomerItemNumber());
        $this->assertSame('sku-' . static::ID_PRODUCT_CONCRETE_EXACT, $productConcretePageSearchTransfers[0]->getSku());
        $this->assertSame(static::ID_PRODUCT_ABSTRACT, $productConcretePageSearchTransfers[0]->getFkProductAbstract());
        $this->assertNull($productConcretePageSearchTransfers[2]->getCustomerItemNumber());
    }

    /**
     * The Yves controller sets the limit from the request query, so the non-strict transfer holds a numeric string.
     */
    public function testSearchProductConcretesSortsThePrefixMatchesInNaturalOrderAfterTheExactMatch(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-10', static::ID_PRODUCT_CONCRETE_PREFIX),
            $this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_EXACT),
            $this->createSearchHit('c7|a-2', static::ID_PRODUCT_CONCRETE_PREFIX_SECOND),
        ]);
        $this->mockProductStorageClient($this->once(), [static::ID_PRODUCT_CONCRETE_EXACT, static::ID_PRODUCT_CONCRETE_PREFIX, static::ID_PRODUCT_CONCRETE_PREFIX_SECOND]);

        // Act
        $result = $this->createPlugin([])->searchProductConcretes($this->createCriteria('a-1'));

        // Assert
        $this->assertSame(
            ['A-1', 'a-2', 'A-10'],
            array_map(static fn (ProductConcretePageSearchTransfer $transfer): ?string => $transfer->getCustomerItemNumber(), $result[static::RESULT_KEY]),
        );
    }

    public function testSearchProductConcretesReturnsTheDecoratedResultWhenOnlyPrefixesMatch(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c7|A-10', static::ID_PRODUCT_CONCRETE_PREFIX)]);
        $this->mockProductStorageClient($this->once(), [static::ID_PRODUCT_CONCRETE_PREFIX]);

        // Act
        $result = $this->createPlugin([])->searchProductConcretes($this->createCriteria('a-1'));

        // Assert
        $this->assertSame([], $result);
    }

    public function testSearchProductConcretesPutsTheExactMatchFirstWhenTheSearchTextHasSeparators(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|AB-123', static::ID_PRODUCT_CONCRETE_PREFIX),
            $this->createSearchHit('c7|AB12', static::ID_PRODUCT_CONCRETE_EXACT),
        ]);
        $this->mockProductStorageClient($this->once(), [static::ID_PRODUCT_CONCRETE_EXACT, static::ID_PRODUCT_CONCRETE_PREFIX]);

        // Act
        $result = $this->createPlugin([])->searchProductConcretes($this->createCriteria('AB-12'));

        // Assert
        $this->assertSame(
            ['AB12', 'AB-123'],
            array_map(static fn (ProductConcretePageSearchTransfer $transfer): ?string => $transfer->getCustomerItemNumber(), $result[static::RESULT_KEY]),
        );
    }

    public function testSearchProductConcretesCutsTheResultToTheLimitGivenAsNumericString(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [
            $this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_EXACT),
            $this->createSearchHit('c7|A-10', static::ID_PRODUCT_CONCRETE_PREFIX),
        ]);
        $this->mockProductStorageClient($this->once(), [static::ID_PRODUCT_CONCRETE_EXACT, static::ID_PRODUCT_CONCRETE_PREFIX]);

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU])
            ->searchProductConcretes($this->createCriteria('a-1')->fromArray(['limit' => '1'], true));

        // Assert
        $this->assertCount(1, $result[static::RESULT_KEY]);
        $this->assertSame(static::ID_PRODUCT_CONCRETE_EXACT, $result[static::RESULT_KEY][0]->getFkProduct());
    }

    public function testSearchProductConcretesSkipsAMatchedProductThatIsNotInStorage(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [$this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_EXACT)]);
        $this->mockProductStorageClient($this->once(), []);

        // Act
        $result = $this->createPlugin([])->searchProductConcretes($this->createCriteria('a-1'));

        // Assert
        $this->assertSame([], $result);
    }

    public function testSearchProductConcretesReturnsTheDecoratedResultWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), [], [], $this->never());
        $this->mockProductStorageClient($this->never(), []);

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU])->searchProductConcretes($this->createCriteria('a-1'));

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_SKU], $this->getFkProducts($result));
    }

    public function testSearchProductConcretesReturnsTheDecoratedResultWhenNoItemNumberMatches(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), []);
        $this->mockProductStorageClient($this->never(), []);

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU])->searchProductConcretes($this->createCriteria('a-1'));

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_SKU], $this->getFkProducts($result));
    }

    public function testSearchProductConcretesDoesNotLookUpABlankSearchString(): void
    {
        // Arrange
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), [], [], $this->never());

        // Act
        $result = $this->createPlugin([])->searchProductConcretes($this->createCriteria(' '));

        // Assert
        $this->assertSame([], $result);
    }

    public function testSearchProductConcretesSetsTheOwnItemNumberOnAProductFoundBySku(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient($this->once(), [], [$this->createSearchHit('c7|B-23', static::ID_PRODUCT_CONCRETE_SKU)], $this->once());
        $this->mockProductStorageClient($this->never(), []);

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU])->searchProductConcretes($this->createCriteria('sku-23'));

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_SKU], $this->getFkProducts($result));
        $this->assertSame('B-23', $result[static::RESULT_KEY][0]->getCustomerItemNumber());
    }

    public function testSearchProductConcretesLooksUpByIdOnlyTheProductsWithoutAnItemNumber(): void
    {
        // Arrange
        $this->mockStorageClient($this->atLeastOnce(), true);
        $this->mockSearchClient(
            $this->once(),
            [$this->createSearchHit('c7|A-1', static::ID_PRODUCT_CONCRETE_EXACT)],
            [],
            $this->once(),
            fn (array $documentIds): bool => $documentIds === [sprintf('customer_item_number:c7:%d', static::ID_PRODUCT_CONCRETE_SKU)],
        );
        $this->mockProductStorageClient($this->once(), [static::ID_PRODUCT_CONCRETE_EXACT]);

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU, static::ID_PRODUCT_CONCRETE_EXACT])->searchProductConcretes($this->createCriteria('a-1'));

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_EXACT, static::ID_PRODUCT_CONCRETE_SKU], $this->getFkProducts($result));
        $this->assertNull($result[static::RESULT_KEY][1]->getCustomerItemNumber());
    }

    public function testSearchProductConcretesByAbstractSearchResultsSetsTheOwnItemNumbers(): void
    {
        // Arrange
        $this->mockStorageClient($this->once(), true);
        $this->mockSearchClient($this->never(), [], [$this->createSearchHit('c7|B-23', static::ID_PRODUCT_CONCRETE_SKU)], $this->once());

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU, static::ID_PRODUCT_CONCRETE_PREFIX])
            ->searchProductConcretesByAbstractSearchResults([['id_product_abstract' => static::ID_PRODUCT_ABSTRACT]]);

        // Assert
        $this->assertSame('B-23', $result[static::RESULT_KEY][0]->getCustomerItemNumber());
        $this->assertNull($result[static::RESULT_KEY][1]->getCustomerItemNumber());
    }

    public function testSearchProductConcretesByAbstractSearchResultsReadsNothingWithoutACompanyUser(): void
    {
        // Arrange
        $this->mockCompanyUserClient(null);
        $this->mockStorageClient($this->never(), true);
        $this->mockSearchClient($this->never(), [], [], $this->never());

        // Act
        $result = $this->createPlugin([static::ID_PRODUCT_CONCRETE_SKU])
            ->searchProductConcretesByAbstractSearchResults([['id_product_abstract' => static::ID_PRODUCT_ABSTRACT]]);

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_SKU], $this->getFkProducts($result));
    }

    public function testIsApplicableAndSearchByAbstractSearchResultsDelegateToTheDecoratedPlugin(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createMock(ProductConcreteStorageSearchPluginInterface::class);
        $productConcreteStorageSearchPluginMock->expects($this->once())->method('isApplicable')->willReturn(false);
        $productConcreteStorageSearchPluginMock->expects($this->once())
            ->method('searchProductConcretesByAbstractSearchResults')
            ->with([['id_product_abstract' => static::ID_PRODUCT_ABSTRACT]])
            ->willReturn([static::RESULT_KEY => []]);
        $plugin = new CustomerItemNumberProductConcreteStorageSearchPlugin($productConcreteStorageSearchPluginMock);

        // Act
        $isApplicable = $plugin->isApplicable($this->createCriteria('a-1'));
        $result = $plugin->searchProductConcretesByAbstractSearchResults([['id_product_abstract' => static::ID_PRODUCT_ABSTRACT]]);

        // Assert
        $this->assertFalse($isApplicable);
        $this->assertSame([static::RESULT_KEY => []], $result);
    }

    /**
     * @param list<int> $decoratedProductConcreteIds
     */
    protected function createPlugin(array $decoratedProductConcreteIds): CustomerItemNumberProductConcreteStorageSearchPlugin
    {
        $decoratedResult = $decoratedProductConcreteIds === [] ? [] : [
            static::RESULT_KEY => array_map(
                static fn (int $idProductConcrete): ProductConcretePageSearchTransfer => (new ProductConcretePageSearchTransfer())->setFkProduct($idProductConcrete),
                $decoratedProductConcreteIds,
            ),
        ];
        $productConcreteStorageSearchPluginMock = $this->createMock(ProductConcreteStorageSearchPluginInterface::class);
        $productConcreteStorageSearchPluginMock->method('searchProductConcretes')->willReturn($decoratedResult);
        $productConcreteStorageSearchPluginMock->method('searchProductConcretesByAbstractSearchResults')->willReturn($decoratedResult);

        return new CustomerItemNumberProductConcreteStorageSearchPlugin($productConcreteStorageSearchPluginMock);
    }

    protected function createCriteria(string $searchString): ProductConcreteCriteriaFilterTransfer
    {
        return (new ProductConcreteCriteriaFilterTransfer())->setSearchString($searchString);
    }

    /**
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $result
     *
     * @return list<int|null>
     */
    protected function getFkProducts(array $result): array
    {
        return array_map(static fn (ProductConcretePageSearchTransfer $transfer): ?int => $transfer->getFkProduct(), $result[static::RESULT_KEY] ?? []);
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
     * @param list<array<string, mixed>> $hits Hits of the item number text query (`multiSearch()`).
     * @param list<array<string, mixed>> $idHits Hits of the query by product concrete IDs (`search()`).
     * @param (callable(list<string>): bool)|null $documentIdsAssertion
     */
    protected function mockSearchClient(
        InvocationOrder $invocationRule,
        array $hits,
        array $idHits = [],
        ?InvocationOrder $idInvocationRule = null,
        ?callable $documentIdsAssertion = null,
    ): void {
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($invocationRule)
            ->method('multiSearch')
            ->willReturnCallback(function (array $searchQueries) use ($hits): array {
                return [array_key_first($searchQueries) => $this->createResultSet($hits)];
            });
        $searchClientMock->expects($idInvocationRule ?? $this->any())
            ->method('search')
            ->with($this->callback(static fn (QueryInterface $query): bool => $documentIdsAssertion === null
                || $documentIdsAssertion($query->getSearchQuery()->toArray()['query']['ids']['values'])))
            ->willReturnCallback(fn (): ResultSet => $this->createResultSet($idHits));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH, $searchClientMock);
    }

    /**
     * @param list<array<string, mixed>> $hits
     */
    protected function createResultSet(array $hits): ResultSet
    {
        $resultSetMock = $this->createMock(ResultSet::class);
        $resultSetMock->method('getResults')->willReturn(array_map(static fn (array $hit): Result => new Result($hit), $hits));

        return $resultSetMock;
    }

    /**
     * @param list<int> $productConcreteIdsInStorage
     */
    protected function mockProductStorageClient(InvocationOrder $invocationRule, array $productConcreteIdsInStorage): void
    {
        $productStorageClientMock = $this->createMock(ProductStorageClientInterface::class);
        $productStorageClientMock->expects($invocationRule)
            ->method('getProductConcreteViewTransfers')
            ->willReturnCallback(static function (array $productConcreteIds, string $localeName) use ($productConcreteIdsInStorage): array {
                $productViewTransfers = [];

                foreach (array_intersect($productConcreteIds, $productConcreteIdsInStorage) as $idProductConcrete) {
                    $productViewTransfers[] = (new ProductViewTransfer())
                        ->setIdProductConcrete($idProductConcrete)
                        ->setIdProductAbstract(static::ID_PRODUCT_ABSTRACT)
                        ->setSku('sku-' . $idProductConcrete);
                }

                return $productViewTransfers;
            });
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_STORAGE, $productStorageClientMock);
    }
}
