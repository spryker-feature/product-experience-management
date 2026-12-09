<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor;

use Elastica\ResultSet;

interface CustomerItemNumberMatchExtractorInterface
{
    /**
     * @return array<string, array<int, array<string, string|int>>> Suggestion data of each matched top hit, by suggestion type and hit position.
     */
    public function extractSuggestionDataByType(ResultSet $resultSet): array;

    /**
     * @return array<int, array<string, string|int>> Keys are the positions of the hits.
     */
    public function extractMatchDataByHitPosition(ResultSet $resultSet): array;
}
