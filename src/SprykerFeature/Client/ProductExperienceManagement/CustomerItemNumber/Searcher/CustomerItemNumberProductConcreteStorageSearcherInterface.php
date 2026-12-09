<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Searcher;

use Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer;

interface CustomerItemNumberProductConcreteStorageSearcherInterface
{
    /**
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $productConcreteSearchResult
     *
     * @return array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>>
     */
    public function expandProductConcreteSearchResult(
        ProductConcreteCriteriaFilterTransfer $productConcreteCriteriaFilterTransfer,
        array $productConcreteSearchResult,
    ): array;

    /**
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $productConcreteSearchResult
     *
     * @return array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>>
     */
    public function expandProductConcreteSearchResultWithItemNumbers(array $productConcreteSearchResult): array;
}
