<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\Search;

use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;

/**
 * Decorates the given spelling suggestion result formatter, for example `SpellingSuggestionResultFormatterPlugin`.
 *
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberSpellingSuggestionResultFormatterPlugin extends AbstractPlugin implements ResultFormatterPluginInterface
{
    public function __construct(protected readonly ResultFormatterPluginInterface $spellingSuggestionResultFormatterPlugin)
    {
    }

    /**
     * {@inheritDoc}
     * - Returns the name of the decorated spelling suggestion result formatter, so the result keeps its key.
     *
     * @api
     */
    public function getName(): string
    {
        return $this->spellingSuggestionResultFormatterPlugin->getName();
    }

    /**
     * {@inheritDoc}
     * - Formats the result with the decorated spelling suggestion result formatter.
     * - Returns `null` instead of the "Did you mean" suggestion when a hit matched a customer item number of `CustomerItemNumberSearchQueryExpanderPlugin` exactly: the search text is an item number, not a typo.
     * - Reads the match from the named queries of the search hits: no extra search or storage request.
     * - Returns the decorated result unchanged for a prefix match, for a search without a match and for a search result that is no Elastica result set.
     *
     * @api
     *
     * @param mixed $searchResult
     * @param array<string, mixed> $requestParameters
     */
    public function formatResult($searchResult, array $requestParameters = []): mixed
    {
        return $this->getFactory()
            ->createCustomerItemNumberSpellingSuggestionFilter()
            ->filterSpellingSuggestion(
                $this->spellingSuggestionResultFormatterPlugin->formatResult($searchResult, $requestParameters),
                $searchResult,
            );
    }
}
