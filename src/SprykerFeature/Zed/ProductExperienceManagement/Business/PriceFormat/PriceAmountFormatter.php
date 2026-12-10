<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat;

use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as ProductExperienceManagementSharedConfig;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class PriceAmountFormatter implements PriceAmountFormatterInterface
{
    protected const int MAX_AMOUNT = 2147483647;

    protected const string INTEGER_PATTERN = '\d+';

    public function __construct(protected ProductExperienceManagementConfig $config)
    {
    }

    public function format(int $amount, ?string $priceFormat, int $fractionDigits): string
    {
        $decimalSeparator = $this->findDecimalSeparator($this->resolvePriceFormat($priceFormat));

        if ($decimalSeparator === null || $fractionDigits <= 0) {
            return (string)$amount;
        }

        $paddedAmount = str_pad((string)$amount, $fractionDigits + 1, '0', STR_PAD_LEFT);

        return substr($paddedAmount, 0, -$fractionDigits) . $decimalSeparator . substr($paddedAmount, -$fractionDigits);
    }

    public function isValid(string $amount, string $priceFormat, int $fractionDigits): bool
    {
        $amountPattern = $this->findAmountPattern($priceFormat);

        if ($amountPattern === null || preg_match($amountPattern, $amount) !== 1) {
            return false;
        }

        $parsedAmount = $this->parse($amount, $priceFormat, $fractionDigits);

        return $parsedAmount <= static::MAX_AMOUNT;
    }

    public function parse(string $amount, ?string $priceFormat, int $fractionDigits): ?int
    {
        if ($amount === '') {
            return null;
        }

        $decimalSeparator = $this->findDecimalSeparator($this->resolvePriceFormat($priceFormat));

        if ($decimalSeparator === null) {
            return (int)$amount;
        }

        $amountParts = explode($decimalSeparator, $amount, 2);
        $fraction = str_pad($amountParts[1] ?? '', $fractionDigits + 1, '0');
        $truncatedAmount = (int)($amountParts[0] . substr($fraction, 0, $fractionDigits));

        return $this->roundByFirstDroppedDigit($truncatedAmount, (int)$fraction[$fractionDigits]);
    }

    public function resolvePriceFormat(?string $priceFormat): string
    {
        return $priceFormat ?? ProductExperienceManagementSharedConfig::PRICE_FORMAT_CENTS;
    }

    protected function findAmountPattern(string $priceFormat): ?string
    {
        if ($priceFormat === ProductExperienceManagementSharedConfig::PRICE_FORMAT_CENTS) {
            return '/^' . static::INTEGER_PATTERN . '\z/';
        }

        $decimalSeparator = $this->findDecimalSeparator($priceFormat);

        if ($decimalSeparator === null) {
            return null;
        }

        return '/^' . static::INTEGER_PATTERN . '(' . preg_quote($decimalSeparator, '/') . static::INTEGER_PATTERN . ')?\z/';
    }

    protected function roundByFirstDroppedDigit(int $truncatedAmount, int $firstDroppedDigit): int
    {
        if ($firstDroppedDigit < $this->config->getPriceRoundUpFromDigit() || $truncatedAmount === PHP_INT_MAX) {
            return $truncatedAmount;
        }

        return $truncatedAmount + 1;
    }

    /**
     * @return non-empty-string|null
     */
    protected function findDecimalSeparator(string $priceFormat): ?string
    {
        return match ($priceFormat) {
            ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT => ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT,
            ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA => ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA,
            default => null,
        };
    }
}
