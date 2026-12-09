<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader;

interface CustomerItemNumberSuggestionDataReaderInterface
{
    /**
     * @param array<string, mixed> $suggestionsByType Product suggestions that have no item number yet, by type and position.
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, array<int|string, array<string, string|int>>> Suggestion data of the buyer's own item number, by type and position.
     */
    public function getSuggestionDataByType(array $suggestionsByType, string $searchText, array $requestParameters = []): array;
}
