<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

use Elastica\ResultSet;
use Generated\Shared\Transfer\ProductConcretePageSearchTransfer;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor\CustomerItemNumberMatchExtractorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapper;

class CustomerItemNumberProductConcreteSearchResultExpander implements CustomerItemNumberProductConcreteSearchResultExpanderInterface
{
    public function __construct(
        protected readonly CustomerItemNumberMatchExtractorInterface $customerItemNumberMatchExtractor,
        protected readonly CustomerItemNumberProductConcreteExpanderInterface $customerItemNumberProductConcreteExpander,
    ) {
    }

    public function expandProductConcreteSearchResult(mixed $productConcreteSearchResult, mixed $searchResult): mixed
    {
        if (!is_array($productConcreteSearchResult) || !$searchResult instanceof ResultSet) {
            return $productConcreteSearchResult;
        }

        // The product concrete formatter keeps the order of the hits, so a hit and its transfer have the same position.
        foreach ($this->customerItemNumberMatchExtractor->extractMatchDataByHitPosition($searchResult) as $position => $matchData) {
            $productConcretePageSearchTransfer = $productConcreteSearchResult[$position] ?? null;

            if (!$productConcretePageSearchTransfer instanceof ProductConcretePageSearchTransfer) {
                continue;
            }

            $productConcretePageSearchTransfer->setCustomerItemNumber((string)$matchData[CustomerItemNumberMatchNameMapper::KEY_ITEM_NUMBER]);
        }

        // A product found by SKU or name also shows the item number of the owner: one search request by IDs for the products without one.
        return $this->customerItemNumberProductConcreteExpander->expandProductConcretePageSearchTransfers($productConcreteSearchResult);
    }
}
