<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Query;

use Elastica\Query;
use Elastica\Query\Ids;
use Generated\Shared\Transfer\SearchContextTransfer;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\SearchContextAwareQueryInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * A query object built per read with the document IDs of one owner, not a stack plugin.
 */
class CustomerItemNumberIdsQuery implements QueryInterface, SearchContextAwareQueryInterface
{
    protected SearchContextTransfer $searchContextTransfer;

    /**
     * @param list<string> $searchDocumentIds `customer_item_number:{ownerKey}:{idProductConcrete}`.
     * @param string|null $storeName Null uses the current store.
     */
    public function __construct(protected readonly array $searchDocumentIds, ?string $storeName = null)
    {
        $this->searchContextTransfer = (new SearchContextTransfer())
            ->setSourceIdentifier(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER)
            ->setStoreName($storeName);
    }

    public function getSearchQuery(): Query
    {
        return (new Query(new Ids($this->searchDocumentIds)))
            ->setSize(count($this->searchDocumentIds));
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
