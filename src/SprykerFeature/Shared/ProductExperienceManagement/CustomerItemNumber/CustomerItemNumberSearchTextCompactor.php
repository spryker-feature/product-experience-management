<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Shared\ProductExperienceManagement\CustomerItemNumber;

class CustomerItemNumberSearchTextCompactor
{
    protected const string NOT_LETTER_OR_DIGIT_PATTERN = '/[^\p{L}\p{N}]+/u';

    public static function compact(string $text): string
    {
        return mb_strtolower((string)preg_replace(static::NOT_LETTER_OR_DIGIT_PATTERN, '', $text));
    }

    public static function calculateMatchedLength(string $itemNumber, string $compactSearchText): int
    {
        if (static::compact($itemNumber) === $compactSearchText) {
            return mb_strlen($itemNumber);
        }

        $remainingLength = mb_strlen($compactSearchText);
        $itemNumberLength = mb_strlen($itemNumber);

        for ($position = 0; $position < $itemNumberLength; $position++) {
            $remainingLength -= mb_strlen(static::compact(mb_substr($itemNumber, $position, 1)));

            if ($remainingLength <= 0) {
                return $position + 1;
            }
        }

        return $itemNumberLength;
    }
}
