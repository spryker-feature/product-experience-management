<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

use Elastica\ResultSet;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor\CustomerItemNumberMatchExtractorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapper;

class CustomerItemNumberCompletionExpander implements CustomerItemNumberCompletionExpanderInterface
{
    public function __construct(protected readonly CustomerItemNumberMatchExtractorInterface $customerItemNumberMatchExtractor)
    {
    }

    public function expandCompletion(mixed $completion, mixed $searchResult): mixed
    {
        if (!is_array($completion) || !$searchResult instanceof ResultSet) {
            return $completion;
        }

        $itemNumbers = $this->getMatchedItemNumbers($this->customerItemNumberMatchExtractor->extractSuggestionDataByType($searchResult));

        if ($itemNumbers === []) {
            return $completion;
        }

        return $this->mergeItemNumbersIntoCompletion($itemNumbers, $completion);
    }

    /**
     * @param array<string, array<int, array<string, string|int>>> $suggestionDataByType
     *
     * @return list<string> The exact match first, then the prefix matches in natural order.
     */
    protected function getMatchedItemNumbers(array $suggestionDataByType): array
    {
        $exactItemNumbers = [];
        $prefixItemNumbers = [];

        foreach ($suggestionDataByType as $suggestionDataByPosition) {
            foreach ($suggestionDataByPosition as $suggestionData) {
                $itemNumber = (string)$suggestionData[CustomerItemNumberMatchNameMapper::KEY_ITEM_NUMBER];

                if (mb_strlen($itemNumber) === $suggestionData[CustomerItemNumberMatchNameMapper::KEY_MATCHED_LENGTH]) {
                    $exactItemNumbers[$itemNumber] = $itemNumber;

                    continue;
                }

                $prefixItemNumbers[$itemNumber] = $itemNumber;
            }
        }

        natcasesort($prefixItemNumbers);

        return array_values($exactItemNumbers + $prefixItemNumbers);
    }

    /**
     * @param list<string> $itemNumbers
     * @param array<mixed> $completion
     *
     * @return list<string>
     */
    protected function mergeItemNumbersIntoCompletion(array $itemNumbers, array $completion): array
    {
        $mergedCompletion = [];

        // A completion term that differs only in letter case from an item number is the same suggestion for the buyer.
        foreach ([...$itemNumbers, ...$completion] as $completionTerm) {
            $mergedCompletion[mb_strtolower((string)$completionTerm)] ??= (string)$completionTerm;
        }

        return array_values($mergedCompletion);
    }
}
