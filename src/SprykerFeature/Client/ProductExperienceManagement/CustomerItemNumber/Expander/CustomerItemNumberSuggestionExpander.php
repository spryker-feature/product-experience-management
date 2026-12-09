<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

use Elastica\ResultSet;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor\CustomerItemNumberMatchExtractorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberSuggestionDataReaderInterface;

class CustomerItemNumberSuggestionExpander implements CustomerItemNumberSuggestionExpanderInterface
{
    public const string KEY_CUSTOMER_ITEM_NUMBER = 'customer_item_number';

    protected const string SUGGESTION_KEY_SEPARATOR = "\x1F";

    /**
     * @uses \SprykerShop\Yves\CatalogPage\Controller\SuggestionController::PARAM_SEARCH_QUERY
     */
    protected const string PARAMETER_SEARCH_QUERY = 'q';

    public function __construct(
        protected readonly CustomerItemNumberMatchExtractorInterface $customerItemNumberMatchExtractor,
        protected readonly CustomerItemNumberSuggestionDataReaderInterface $customerItemNumberSuggestionDataReader,
    ) {
    }

    /**
     * @param array<string, mixed> $requestParameters
     */
    public function expandSuggestionsByType(mixed $suggestionsByType, mixed $searchResult, array $requestParameters = []): mixed
    {
        return $this->expandSuggestionsByTypeOfSearchResults(['' => $suggestionsByType], ['' => $searchResult], $requestParameters)[''];
    }

    /**
     * @param array<string, mixed> $suggestionsByTypeBySearchKey
     * @param array<string, mixed> $searchResults
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function expandSuggestionsByTypeOfSearchResults(array $suggestionsByTypeBySearchKey, array $searchResults, array $requestParameters = []): array
    {
        $suggestionsWithoutItemNumber = [];

        foreach ($suggestionsByTypeBySearchKey as $searchKey => $suggestionsByType) {
            $searchKey = (string)$searchKey;
            $searchResult = $searchResults[$searchKey] ?? null;

            if (!is_array($suggestionsByType) || !$searchResult instanceof ResultSet) {
                continue;
            }

            $suggestionsByTypeBySearchKey[$searchKey] = $this->expandMatchedSuggestions($suggestionsByType, $searchResult);

            foreach ($this->getSuggestionsWithoutItemNumber($suggestionsByTypeBySearchKey[$searchKey]) as $type => $suggestions) {
                foreach ($suggestions as $position => $suggestion) {
                    $suggestionsWithoutItemNumber[$type][$this->buildSuggestionKey($searchKey, $position)] = $suggestion;
                }
            }
        }

        $suggestionDataByType = $this->customerItemNumberSuggestionDataReader->getSuggestionDataByType(
            $suggestionsWithoutItemNumber,
            (string)($requestParameters[static::PARAMETER_SEARCH_QUERY] ?? ''),
            $requestParameters,
        );

        foreach ($suggestionDataByType as $type => $suggestionDataBySuggestionKey) {
            foreach ($suggestionDataBySuggestionKey as $suggestionKey => $suggestionData) {
                $suggestionKey = (string)$suggestionKey;
                $separatorPosition = (int)strpos($suggestionKey, static::SUGGESTION_KEY_SEPARATOR);
                $searchKey = substr($suggestionKey, 0, $separatorPosition);
                $position = substr($suggestionKey, $separatorPosition + 1);
                $suggestionsByTypeBySearchKey[$searchKey][$type][$position][static::KEY_CUSTOMER_ITEM_NUMBER] = $suggestionData;
            }
        }

        return $suggestionsByTypeBySearchKey;
    }

    /**
     * @param array<string, mixed> $suggestionsByType
     *
     * @return array<string, mixed>
     */
    protected function expandMatchedSuggestions(array $suggestionsByType, ResultSet $searchResult): array
    {
        // The suggestion-by-type formatter keeps the order of the top hits, so a hit and its suggestion have the same position.
        foreach ($this->customerItemNumberMatchExtractor->extractSuggestionDataByType($searchResult) as $type => $suggestionDataByPosition) {
            foreach ($suggestionDataByPosition as $position => $suggestionData) {
                if (!isset($suggestionsByType[$type][$position])) {
                    continue;
                }

                $suggestionsByType[$type][$position][static::KEY_CUSTOMER_ITEM_NUMBER] = $suggestionData;
            }
        }

        return $suggestionsByType;
    }

    protected function buildSuggestionKey(string $searchKey, int|string $position): string
    {
        return $searchKey . static::SUGGESTION_KEY_SEPARATOR . $position;
    }

    /**
     * @param array<string, mixed> $suggestionsByType
     *
     * @return array<string, array<int|string, mixed>>
     */
    protected function getSuggestionsWithoutItemNumber(array $suggestionsByType): array
    {
        $suggestionsWithoutItemNumber = [];

        foreach ($suggestionsByType as $type => $suggestions) {
            foreach (is_array($suggestions) ? $suggestions : [] as $position => $suggestion) {
                if (is_array($suggestion) && !isset($suggestion[static::KEY_CUSTOMER_ITEM_NUMBER])) {
                    $suggestionsWithoutItemNumber[$type][$position] = $suggestion;
                }
            }
        }

        return $suggestionsWithoutItemNumber;
    }
}
