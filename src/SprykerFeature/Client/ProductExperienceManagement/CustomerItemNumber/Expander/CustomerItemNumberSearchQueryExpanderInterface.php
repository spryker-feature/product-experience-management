<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;

interface CustomerItemNumberSearchQueryExpanderInterface
{
    /**
     * @param array<string, mixed> $requestParameters
     */
    public function expandQuery(QueryInterface $searchQuery, array $requestParameters = []): QueryInterface;

    /**
     * @param array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface> $searchQueries
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface>
     */
    public function expandQueries(array $searchQueries, array $requestParameters = []): array;
}
