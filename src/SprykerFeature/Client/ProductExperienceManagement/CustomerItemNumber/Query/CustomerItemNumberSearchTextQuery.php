<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Query;

use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Prefix;
use Elastica\Query\Term;
use Generated\Shared\Transfer\SearchContextTransfer;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\SearchContextAwareQueryInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Finds the customer item numbers of one owner that are equal to the search text or start with it.
 * The exact match scores higher, so it comes first within the size.
 * The owner number is `{ownerKey}|{compact search text}`, the format of the indexed field (lowercase, letters and digits only).
 */
class CustomerItemNumberSearchTextQuery implements QueryInterface, SearchContextAwareQueryInterface
{
    protected const float EXACT_MATCH_BOOST = 10.0;

    protected SearchContextTransfer $searchContextTransfer;

    public function __construct(
        protected readonly string $ownerNumber,
        protected readonly int $size,
        protected readonly bool $isPrefixMatchEnabled,
    ) {
        $this->searchContextTransfer = (new SearchContextTransfer())
            ->setSourceIdentifier(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER);
    }

    public function getSearchQuery(): Query
    {
        $boolQuery = (new BoolQuery())
            ->addShould((new Term())->setTerm(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER_COMPACT, $this->ownerNumber, static::EXACT_MATCH_BOOST))
            ->setMinimumShouldMatch(1);

        if ($this->isPrefixMatchEnabled) {
            $boolQuery->addShould((new Prefix())->setPrefix(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER_COMPACT, $this->ownerNumber));
        }

        return (new Query($boolQuery))->setSize($this->size);
    }

    public function getSearchContext(): SearchContextTransfer
    {
        return $this->searchContextTransfer;
    }

    public function setSearchContext(SearchContextTransfer $searchContextTransfer): void
    {
        $this->searchContextTransfer = $searchContextTransfer;
    }
}
