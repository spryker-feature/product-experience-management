<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor;

use Elastica\ResultSet;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapper;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapperInterface;

class CustomerItemNumberMatchExtractor implements CustomerItemNumberMatchExtractorInterface
{
    /**
     * @uses \Spryker\Client\SearchElasticsearch\Plugin\QueryExpander\SuggestionByTypeQueryExpanderPlugin::AGGREGATION_NAME
     */
    protected const string AGGREGATION_NAME_SUGGESTION_BY_TYPE = 'suggestion-by-type';

    /**
     * @uses \Spryker\Client\SearchElasticsearch\Plugin\QueryExpander\SuggestionByTypeQueryExpanderPlugin::NESTED_AGGREGATION_NAME
     */
    protected const string AGGREGATION_NAME_TOP_HITS = 'top-hits';

    protected const string KEY_BUCKETS = 'buckets';

    protected const string KEY_BUCKET_KEY = 'key';

    protected const string KEY_HITS = 'hits';

    protected const string KEY_MATCHED_QUERIES = 'matched_queries';

    public function __construct(protected readonly CustomerItemNumberMatchNameMapperInterface $customerItemNumberMatchNameMapper)
    {
    }

    /**
     * @return array<string, array<int, array<string, string|int>>>
     */
    public function extractSuggestionDataByType(ResultSet $resultSet): array
    {
        $suggestionDataByType = [];
        $aggregations = $resultSet->getAggregations();

        foreach ($aggregations[static::AGGREGATION_NAME_SUGGESTION_BY_TYPE][static::KEY_BUCKETS] ?? [] as $bucket) {
            $type = (string)($bucket[static::KEY_BUCKET_KEY] ?? '');
            $hits = $bucket[static::AGGREGATION_NAME_TOP_HITS][static::KEY_HITS][static::KEY_HITS] ?? [];

            foreach ($hits as $position => $hit) {
                $suggestionData = $this->findSuggestionData($hit[static::KEY_MATCHED_QUERIES] ?? []);

                if ($suggestionData !== null) {
                    $suggestionDataByType[$type][(int)$position] = $suggestionData;
                }
            }
        }

        return $suggestionDataByType;
    }

    /**
     * @return array<int, array<string, string|int>> Keys are the positions of the hits.
     */
    public function extractMatchDataByHitPosition(ResultSet $resultSet): array
    {
        $matchDataByHitPosition = [];

        foreach ($resultSet->getResults() as $position => $result) {
            $matchData = $this->findSuggestionData($result->getHit()[static::KEY_MATCHED_QUERIES] ?? []);

            if ($matchData !== null) {
                $matchDataByHitPosition[(int)$position] = $matchData;
            }
        }

        return $matchDataByHitPosition;
    }

    /**
     * @param array<string> $matchNames
     *
     * @return array<string, string|int>|null
     */
    protected function findSuggestionData(array $matchNames): ?array
    {
        $firstSuggestionData = null;

        foreach ($matchNames as $matchName) {
            $suggestionData = $this->customerItemNumberMatchNameMapper->findSuggestionDataByMatchName($matchName);

            if ($suggestionData === null) {
                continue;
            }

            // An abstract product can match several item numbers (one per variant); the exact match wins.
            if (mb_strlen((string)$suggestionData[CustomerItemNumberMatchNameMapper::KEY_ITEM_NUMBER]) === $suggestionData[CustomerItemNumberMatchNameMapper::KEY_MATCHED_LENGTH]) {
                return $suggestionData;
            }

            $firstSuggestionData ??= $suggestionData;
        }

        return $firstSuggestionData;
    }
}
