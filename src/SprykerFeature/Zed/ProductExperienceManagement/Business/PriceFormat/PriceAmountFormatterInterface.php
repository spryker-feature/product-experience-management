<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat;

interface PriceAmountFormatterInterface
{
    public function format(int $amount, ?string $priceFormat, int $fractionDigits): string;

    public function isValid(string $amount, string $priceFormat, int $fractionDigits): bool;

    public function parse(string $amount, ?string $priceFormat, int $fractionDigits): ?int;

    public function resolvePriceFormat(?string $priceFormat): string;
}
