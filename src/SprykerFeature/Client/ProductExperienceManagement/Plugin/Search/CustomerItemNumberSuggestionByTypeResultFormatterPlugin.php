<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\Search;

use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\SearchExtension\Dependency\Plugin\MultiResultFormatterPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberSuggestionByTypeResultFormatterPlugin extends AbstractPlugin implements MultiResultFormatterPluginInterface
{
    /**
     * {@inheritDoc}
     * - Decorates the given suggestion-by-type result formatter, for example `CurrencyAwareSuggestionByTypeResultFormatter`.
     *
     * @api
     */
    public function __construct(protected readonly ResultFormatterPluginInterface $suggestionByTypeResultFormatterPlugin)
    {
    }

    /**
     * {@inheritDoc}
     * - Returns the name of the decorated suggestion-by-type result formatter, so the result keeps its key.
     *
     * @api
     */
    public function getName(): string
    {
        return (string)$this->suggestionByTypeResultFormatterPlugin->getName();
    }

    /**
     * {@inheritDoc}
     * - Formats the result with the decorated suggestion-by-type result formatter.
     * - Adds the key `customer_item_number` (`item_number`, `sku`, `matched_length`) to each suggestion whose product
     *   matched a customer item number of `CustomerItemNumberSearchQueryExpanderPlugin`. An exact match wins over a prefix match.
     * - Uses the named queries of the search response for the matched suggestions: no extra request for them.
     * - Adds `customer_item_number` with `matched_length` 0 to the other product suggestions (found by SKU or name) whose product
     *   has an item number of the owner of the current company user. For an abstract product it uses the variant whose SKU
     *   is the search text (`q`), else the first variant with a number. Costs one owner flag read; only when the owner has
     *   numbers, one product abstract storage read and one search request by IDs. Reads nothing without a company user.
     * - Leaves other suggestions and other keys unchanged.
     *
     * @api
     *
     * @param mixed $searchResult
     * @param array<string, mixed> $requestParameters
     *
     * @return mixed
     */
    public function formatResult($searchResult, array $requestParameters = []): mixed
    {
        return $this->getFactory()
            ->createCustomerItemNumberSuggestionExpander()
            ->expandSuggestionsByType(
                $this->suggestionByTypeResultFormatterPlugin->formatResult($searchResult, $requestParameters),
                $searchResult,
                $requestParameters,
            );
    }

    /**
     * {@inheritDoc}
     * - Formats each result like `formatResult()`, with one owner flag read, one product abstract storage read and one search request by IDs
     *   for the products of all results.
     *
     * @api
     *
     * @param array<string, mixed> $searchResults
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function formatResults(array $searchResults, array $requestParameters = []): array
    {
        $suggestionsByTypeBySearchKey = [];

        foreach ($searchResults as $searchKey => $searchResult) {
            $suggestionsByTypeBySearchKey[$searchKey] = $this->suggestionByTypeResultFormatterPlugin->formatResult($searchResult, $requestParameters);
        }

        return $this->getFactory()
            ->createCustomerItemNumberSuggestionExpander()
            ->expandSuggestionsByTypeOfSearchResults($suggestionsByTypeBySearchKey, $searchResults, $requestParameters);
    }
}
