<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Filter;

use Elastica\ResultSet;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor\CustomerItemNumberMatchExtractorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapper;

class CustomerItemNumberSpellingSuggestionFilter implements CustomerItemNumberSpellingSuggestionFilterInterface
{
    public function __construct(protected readonly CustomerItemNumberMatchExtractorInterface $customerItemNumberMatchExtractor)
    {
    }

    public function filterSpellingSuggestion(mixed $spellingSuggestion, mixed $searchResult): mixed
    {
        if ($spellingSuggestion === null || !$searchResult instanceof ResultSet) {
            return $spellingSuggestion;
        }

        return $this->hasExactMatch($searchResult) ? null : $spellingSuggestion;
    }

    protected function hasExactMatch(ResultSet $searchResult): bool
    {
        foreach ($this->customerItemNumberMatchExtractor->extractMatchDataByHitPosition($searchResult) as $matchData) {
            if (mb_strlen((string)$matchData[CustomerItemNumberMatchNameMapper::KEY_ITEM_NUMBER]) === $matchData[CustomerItemNumberMatchNameMapper::KEY_MATCHED_LENGTH]) {
                return true;
            }
        }

        return false;
    }
}
