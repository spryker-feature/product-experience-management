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
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;
use SprykerFeature\Client\ProductExperienceManagement\Plugin\Search\CustomerItemNumberSpellingSuggestionResultFormatterPlugin;
use SprykerFeatureTest\Client\ProductExperienceManagement\ProductExperienceManagementClientTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Client
 * @group ProductExperienceManagement
 * @group Plugin
 * @group Search
 * @group CustomerItemNumberSpellingSuggestionResultFormatterPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberSpellingSuggestionResultFormatterPluginTest extends Unit
{
    protected const string FORMATTER_NAME = 'spellingSuggestion';

    protected const string SPELLING_SUGGESTION = 'ace 1000';

    protected ProductExperienceManagementClientTester $tester;

    public function testGetNameReturnsTheNameOfTheDecoratedFormatter(): void
    {
        // Act
        $name = (new CustomerItemNumberSpellingSuggestionResultFormatterPlugin($this->createSpellingSuggestionFormatterMock(static::SPELLING_SUGGESTION)))->getName();

        // Assert
        $this->assertSame(static::FORMATTER_NAME, $name);
    }

    public function testFormatResultReturnsNoSuggestionWhenAHitMatchedACustomerItemNumberExactly(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([[], [$this->createMatchName('ACME-1001', 9)]]);

        // Act
        $spellingSuggestion = (new CustomerItemNumberSpellingSuggestionResultFormatterPlugin($this->createSpellingSuggestionFormatterMock(static::SPELLING_SUGGESTION)))
            ->formatResult($resultSet);

        // Assert
        $this->assertNull($spellingSuggestion);
    }

    public function testFormatResultKeepsTheSuggestionWhenHitsMatchedACustomerItemNumberByPrefixOnly(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([[$this->createMatchName('ACME-1001', 4)]]);

        // Act
        $spellingSuggestion = (new CustomerItemNumberSpellingSuggestionResultFormatterPlugin($this->createSpellingSuggestionFormatterMock(static::SPELLING_SUGGESTION)))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame(static::SPELLING_SUGGESTION, $spellingSuggestion);
    }

    public function testFormatResultKeepsTheSuggestionWhenNoHitMatchedACustomerItemNumber(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([[], ['boost-by-label']]);

        // Act
        $spellingSuggestion = (new CustomerItemNumberSpellingSuggestionResultFormatterPlugin($this->createSpellingSuggestionFormatterMock(static::SPELLING_SUGGESTION)))
            ->formatResult($resultSet);

        // Assert
        $this->assertSame(static::SPELLING_SUGGESTION, $spellingSuggestion);
    }

    public function testFormatResultReturnsNullWhenThereIsNoSuggestion(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([[$this->createMatchName('ACME-1001', 9)]]);

        // Act
        $spellingSuggestion = (new CustomerItemNumberSpellingSuggestionResultFormatterPlugin($this->createSpellingSuggestionFormatterMock(null)))
            ->formatResult($resultSet);

        // Assert
        $this->assertNull($spellingSuggestion);
    }

    public function testFormatResultKeepsTheSuggestionWhenTheSearchResultIsNoElasticaResultSet(): void
    {
        // Act
        $spellingSuggestion = (new CustomerItemNumberSpellingSuggestionResultFormatterPlugin($this->createSpellingSuggestionFormatterMock(static::SPELLING_SUGGESTION)))
            ->formatResult(['hits' => []]);

        // Assert
        $this->assertSame(static::SPELLING_SUGGESTION, $spellingSuggestion);
    }

    protected function createSpellingSuggestionFormatterMock(?string $spellingSuggestion): ResultFormatterPluginInterface
    {
        $spellingSuggestionFormatterMock = $this->createMock(ResultFormatterPluginInterface::class);
        $spellingSuggestionFormatterMock->method('getName')->willReturn(static::FORMATTER_NAME);
        $spellingSuggestionFormatterMock->method('formatResult')->willReturn($spellingSuggestion);

        return $spellingSuggestionFormatterMock;
    }

    /**
     * @param list<list<string>> $matchNamesOfHits Matched query names of each hit.
     */
    protected function createResultSet(array $matchNamesOfHits): ResultSet
    {
        $results = [];

        foreach ($matchNamesOfHits as $matchNames) {
            $resultMock = $this->createMock(Result::class);
            $resultMock->method('getHit')->willReturn($matchNames === [] ? ['_id' => uniqid()] : ['_id' => uniqid(), 'matched_queries' => $matchNames]);
            $results[] = $resultMock;
        }

        $resultSetMock = $this->createMock(ResultSet::class);
        $resultSetMock->method('getResults')->willReturn($results);

        return $resultSetMock;
    }

    protected function createMatchName(string $itemNumber, int $matchedLength): string
    {
        return 'customer_item_number:' . json_encode(['item_number' => $itemNumber, 'sku' => 'sku-' . $itemNumber, 'matched_length' => $matchedLength], JSON_THROW_ON_ERROR);
    }
}
