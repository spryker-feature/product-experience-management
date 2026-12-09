<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement;

use Spryker\Client\Kernel\AbstractBundleConfig;

/**
 * @method \SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig getSharedConfig()
 */
class ProductExperienceManagementConfig extends AbstractBundleConfig
{
    protected const int CUSTOMER_ITEM_NUMBER_SEARCH_PREFIX_MATCH_LIMIT = 20;

    protected const int CUSTOMER_ITEM_NUMBER_SEARCH_PREFIX_MIN_LENGTH = 2;

    /**
     * Specification:
     * - Returns the max. number of customer item numbers that start with the search text and that the catalog search,
     *   the suggestion search and the product concrete search move to the top.
     * - The exact match of the search text is not counted.
     * - A value below 1 is used as 1.
     *
     * @api
     */
    public function getCustomerItemNumberSearchPrefixMatchLimit(): int
    {
        return static::CUSTOMER_ITEM_NUMBER_SEARCH_PREFIX_MATCH_LIMIT;
    }

    /**
     * Specification:
     * - Returns the min. number of characters of the trimmed search text that the search needs to look for item numbers
     *   that start with the text. A shorter text finds only the exact item number.
     * - A value below 1 is used as 1.
     *
     * @api
     */
    public function getCustomerItemNumberSearchPrefixMinLength(): int
    {
        return static::CUSTOMER_ITEM_NUMBER_SEARCH_PREFIX_MIN_LENGTH;
    }
}
