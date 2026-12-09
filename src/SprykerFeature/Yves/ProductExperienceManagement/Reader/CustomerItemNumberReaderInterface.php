<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Reader;

use Generated\Shared\Transfer\ProductViewTransfer;

interface CustomerItemNumberReaderInterface
{
    public function findCustomerItemNumber(ProductViewTransfer $productViewTransfer): ?string;

    /**
     * @param iterable<\Generated\Shared\Transfer\ProductViewTransfer|\Generated\Shared\Transfer\ItemTransfer|array<string, mixed>> $productTransfers The items of a list or a quote. An array element is a grouped bundle with the bundle product under the key `bundleProduct`.
     *
     * @return array<int, string> Item numbers indexed by the ID of the product concrete.
     */
    public function getCustomerItemNumbersIndexedByIdProductConcrete(iterable $productTransfers): array;
}
