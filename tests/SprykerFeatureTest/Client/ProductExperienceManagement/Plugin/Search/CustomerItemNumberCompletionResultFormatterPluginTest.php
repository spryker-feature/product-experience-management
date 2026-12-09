<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Client\ProductExperienceManagement\Plugin\Search;

use Codeception\Test\Unit;
use Elastica\ResultSet;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\Search\CustomerItemNumberCompletionResultFormatterPlugin;
use SprykerFeatureTest\Client\ProductExperienceManagement\ProductExperienceManagementClientTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group ProductExperienceManagement
 * @group Plugin
 * @group Search
 * @group CustomerItemNumberCompletionResultFormatterPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberCompletionResultFormatterPluginTest extends Unit
{
    protected const string FORMATTER_NAME = 'completion';

    protected const string TYPE_PRODUCT_ABSTRACT = 'product_abstract';

    protected const string TYPE_PRODUCT_CONCRETE = 'product_concrete';

    protected ProductExperienceManagementClientTester $tester;

    public function testGetNameReturnsTheNameOfTheDecoratedFormatter(): void
    {
        // Act
        $name = (new CustomerItemNumberCompletionResultFormatterPlugin($this->createCompletionFormatterMock([])))->getName();

        // Assert
        $this->assertSame(static::FORMATTER_NAME, $name);
    }

    public function testFormatResultPutsTheExactMatchFirstThenThePrefixMatchesInNaturalOrderBeforeTheCompletionTerms(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([
            static::TYPE_PRODUCT_ABSTRACT => [
                [$this->createMatchName('A-100', 3)],
                [$this->createMatchName('A-11', 3)],
                [$this->createMatchName('A-1', 3)],
            ],
            static::TYPE_PRODUCT_CONCRETE => [
                [$this->createMatchName('A-100', 3)],
                [],
            ],
        ]);

        // Act
        $completion = (new CustomerItemNumberCompletionResultFormatterPlugin($this->createCompletionFormatterMock(['a-1 camera', 'canon'])))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame(['A-1', 'A-11', 'A-100', 'a-1 camera', 'canon'], $completion);
    }

    public function testFormatResultShowsATermThatDiffersOnlyInLetterCaseOnce(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([static::TYPE_PRODUCT_ABSTRACT => [[$this->createMatchName('ACME-1', 6)]]]);

        // Act
        $completion = (new CustomerItemNumberCompletionResultFormatterPlugin($this->createCompletionFormatterMock(['acme-1', 'acme'])))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame(['ACME-1', 'acme'], $completion);
    }

    public function testFormatResultReturnsTheDecoratedResultWhenNothingMatched(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([static::TYPE_PRODUCT_ABSTRACT => [[], ['boost-by-label']]]);

        // Act
        $completion = (new CustomerItemNumberCompletionResultFormatterPlugin($this->createCompletionFormatterMock(['canon'])))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame(['canon'], $completion);
    }

    public function testFormatResultReturnsTheDecoratedResultWhenTheSearchResultIsNoElasticaResultSet(): void
    {
        // Act
        $completion = (new CustomerItemNumberCompletionResultFormatterPlugin($this->createCompletionFormatterMock(['canon'])))
            ->formatResult(['hits' => []]);

        // Assert
        $this->assertSame(['canon'], $completion);
    }

    /**
     * @param list<string> $completion
     */
    protected function createCompletionFormatterMock(array $completion): ResultFormatterPluginInterface
    {
        $completionFormatterMock = $this->createMock(ResultFormatterPluginInterface::class);
        $completionFormatterMock->method('getName')->willReturn(static::FORMATTER_NAME);
        $completionFormatterMock->method('formatResult')->willReturn($completion);

        return $completionFormatterMock;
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

    protected function createMatchName(string $itemNumber, int $matchedLength): string
    {
        return 'customer_item_number:' . json_encode(['item_number' => $itemNumber, 'sku' => 'sku-' . $itemNumber, 'matched_length' => $matchedLength], JSON_THROW_ON_ERROR);
    }
}
