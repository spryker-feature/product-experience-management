<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\Search;

use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\SearchExtension\Dependency\Plugin\MultiQueryExpanderPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryExpanderPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberSearchQueryExpanderPlugin extends AbstractPlugin implements QueryExpanderPluginInterface, MultiQueryExpanderPluginInterface
{
    /**
     * {@inheritDoc}
     * - Requires an Elasticsearch query with a `MultiMatch` full-text query in `bool.must`. Returns other queries unchanged.
     * - Does nothing for a request without a company user, for an empty search text, or when the owner has no customer item numbers.
     * - Finds the customer item numbers of the owner of the current company user that are equal to the trimmed search text or
     *   start with it (case-insensitive): the exact match and max. `ProductExperienceManagementConfig::getCustomerItemNumberSearchPrefixMatchLimit()` prefix matches.
     * - Looks for prefix matches only when the text has at least `ProductExperienceManagementConfig::getCustomerItemNumberSearchPrefixMinLength()` characters.
     * - Does no lookup for a text longer than `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH` characters.
     * - Replaces the full-text query by "full-text OR mapped product": the mapped abstract and concrete products get a score boost,
     *   the exact match more than the prefix matches. Filters, facets, sorting and pagination do not change.
     * - Names each boost clause with the item number, the concrete SKU and the matched length; see `CustomerItemNumberSuggestionByTypeResultFormatterPlugin`.
     * - Logs an error and returns the query unchanged when the customer item number search fails.
     * - Register it last in the catalog search, suggestion and product concrete search query expander stacks.
     *
     * @api
     *
     * @param array<string, mixed> $requestParameters
     */
    public function expandQuery(QueryInterface $searchQuery, array $requestParameters = []): QueryInterface
    {
        return $this->getFactory()
            ->createCustomerItemNumberSearchQueryExpander()
            ->expandQuery($searchQuery, $requestParameters);
    }

    /**
     * {@inheritDoc}
     * - Expands all queries of one multi-search like `expandQuery()`, with one owner flag read and one search request for all search texts.
     *
     * @api
     *
     * @param array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface> $searchQueries
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface>
     */
    public function expandQueries(array $searchQueries, array $requestParameters = []): array
    {
        return $this->getFactory()
            ->createCustomerItemNumberSearchQueryExpander()
            ->expandQueries($searchQueries, $requestParameters);
    }
}
