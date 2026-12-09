<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter;

/**
 * The customer autocomplete, the choice list the form renders the picked customer from, and the customer
 * column of the list must read the same, or the operator picks one label and sees another.
 */
class CustomerNameFormatter implements CustomerNameFormatterInterface
{
    protected const string FORMAT_FULL_NAME = '%s %s';

    protected const string FORMAT_NAME_WITH_EMAIL = '%s (%s)';

    public function format(?string $firstName, ?string $lastName, ?string $email): string
    {
        $customerName = trim(sprintf(static::FORMAT_FULL_NAME, (string)$firstName, (string)$lastName));
        $customerEmail = (string)$email;

        if ($customerName === '') {
            return $customerEmail;
        }

        if ($customerEmail === '') {
            return $customerName;
        }

        return sprintf(static::FORMAT_NAME_WITH_EMAIL, $customerName, $customerEmail);
    }
}
