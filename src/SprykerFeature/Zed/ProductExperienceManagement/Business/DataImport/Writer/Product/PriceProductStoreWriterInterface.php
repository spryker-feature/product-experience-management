<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Product;

use Orm\Zed\Currency\Persistence\SpyCurrency;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProduct;
use Orm\Zed\Store\Persistence\SpyStore;

interface PriceProductStoreWriterInterface
{
    /**
     * @param array{type: string, store: string, currency: string, net: string|null, gross: string|null}|array<string, mixed> $priceGroup
     */
    public function writePriceProductStore(
        SpyPriceProduct $priceProductEntity,
        SpyStore $storeEntity,
        SpyCurrency $currencyEntity,
        array $priceGroup,
        ?string $priceFormat,
    ): void;
}
