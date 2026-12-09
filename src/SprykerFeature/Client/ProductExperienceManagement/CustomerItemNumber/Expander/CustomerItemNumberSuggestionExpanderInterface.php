<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

interface CustomerItemNumberSuggestionExpanderInterface
{
    /**
     * @param mixed $suggestionsByType Result of the suggestion-by-type formatter: `array<string, list<array<string, mixed>>>`.
     * @param mixed $searchResult Raw search result; only an Elastica `ResultSet` carries the matched queries.
     * @param array<string, mixed> $requestParameters
     */
    public function expandSuggestionsByType(mixed $suggestionsByType, mixed $searchResult, array $requestParameters = []): mixed;

    /**
     * @param array<string, mixed> $suggestionsByTypeBySearchKey Result of the suggestion-by-type formatter of each search of a multi-search.
     * @param array<string, mixed> $searchResults Raw search result of each search, keyed like `$suggestionsByTypeBySearchKey`.
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function expandSuggestionsByTypeOfSearchResults(array $suggestionsByTypeBySearchKey, array $searchResults, array $requestParameters = []): array;
}
