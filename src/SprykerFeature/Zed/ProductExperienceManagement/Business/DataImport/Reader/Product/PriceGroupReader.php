<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product;

class PriceGroupReader implements PriceGroupReaderInterface
{
    protected const string PRICE_COLUMN_PATTERN = '/^price\.(\w+)\.(\w+)\.(\w+)\.(net|gross)$/';

    protected const string PRICE_GROUP_KEY_FORMAT = '%s-%s-%s';

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array{type: string, store: string, currency: string, net: string|null, gross: string|null}>
     */
    public function getPriceGroups(array $row): array
    {
        $priceGroups = [];

        foreach ($row as $header => $value) {
            if (!preg_match(static::PRICE_COLUMN_PATTERN, $header, $matches)) {
                continue;
            }

            $priceType = strtoupper($matches[1]);
            $storeName = strtoupper($matches[2]);
            $currencyCode = strtoupper($matches[3]);
            $amountType = strtolower($matches[4]);

            $groupKey = sprintf(static::PRICE_GROUP_KEY_FORMAT, $priceType, $storeName, $currencyCode);

            if (!isset($priceGroups[$groupKey])) {
                $priceGroups[$groupKey] = [
                    PriceGroupReaderInterface::PRICE_GROUP_KEY_TYPE => $priceType,
                    PriceGroupReaderInterface::PRICE_GROUP_KEY_STORE => $storeName,
                    PriceGroupReaderInterface::PRICE_GROUP_KEY_CURRENCY => $currencyCode,
                    PriceGroupReaderInterface::PRICE_GROUP_KEY_NET => null,
                    PriceGroupReaderInterface::PRICE_GROUP_KEY_GROSS => null,
                ];
            }

            $priceGroups[$groupKey][$amountType] = trim($value);
        }

        /** @var array<string, array{type: string, store: string, currency: string, net: string|null, gross: string|null}> $priceGroups */
        return $priceGroups;
    }
}
