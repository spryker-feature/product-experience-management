<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product;

interface PriceGroupReaderInterface
{
    public const string PRICE_GROUP_KEY_TYPE = 'type';

    public const string PRICE_GROUP_KEY_STORE = 'store';

    public const string PRICE_GROUP_KEY_CURRENCY = 'currency';

    public const string PRICE_GROUP_KEY_NET = 'net';

    public const string PRICE_GROUP_KEY_GROSS = 'gross';

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array{type: string, store: string, currency: string, net: string|null, gross: string|null}>
     */
    public function getPriceGroups(array $row): array;
}
