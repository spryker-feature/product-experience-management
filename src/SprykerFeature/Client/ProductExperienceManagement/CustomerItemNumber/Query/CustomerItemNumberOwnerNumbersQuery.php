<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Query;

use Elastica\Query;
use Elastica\Query\Terms;
use Generated\Shared\Transfer\SearchContextTransfer;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\SearchContextAwareQueryInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * A query object built per read with the owner numbers of one owner, not a stack plugin.
 * Finds the customer item numbers that are equal to one of the owner numbers (no prefix match).
 */
class CustomerItemNumberOwnerNumbersQuery implements QueryInterface, SearchContextAwareQueryInterface
{
    protected SearchContextTransfer $searchContextTransfer;

    /**
     * @param list<string> $ownerNumbers `{ownerKey}|{lowercased item number}`, the format of the indexed field.
     * @param string|null $storeName Null uses the current store.
     */
    public function __construct(protected readonly array $ownerNumbers, ?string $storeName = null)
    {
        $this->searchContextTransfer = (new SearchContextTransfer())
            ->setSourceIdentifier(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER)
            ->setStoreName($storeName);
    }

    public function getSearchQuery(): Query
    {
        return (new Query(new Terms(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER, $this->ownerNumbers)))
            ->setSize(count($this->ownerNumbers));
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
