<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement;

use Spryker\Zed\Kernel\AbstractBundleConfig;

/**
 * @method \SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig getSharedConfig()
 */
class ProductExperienceManagementConfig extends AbstractBundleConfig
{
    protected const int PRICE_ROUND_UP_FROM_DIGIT = 5;

    /**
     * Specification:
     * - Defines the concrete product status that activates a concrete product.
     *
     * @see \Orm\Zed\Product\Persistence\Map\SpyProductTableMap::COL_IS_ACTIVE
     */
    protected const string PRODUCT_CONCRETE_STATUS_ACTIVE = 'active';

    /**
     * Specification:
     * - Defines the concrete product status that deactivates a concrete product.
     *
     * @see \Orm\Zed\Product\Persistence\Map\SpyProductTableMap::COL_IS_ACTIVE
     */
    protected const string PRODUCT_CONCRETE_STATUS_INACTIVE = 'inactive';

    /**
     * Specification:
     * - Defines the maximum number of customer item numbers one owner can have.
     * - Fallback for the Back Office setting `catalog:customer_item_numbers:limits:max_item_numbers_per_owner`, used until `configuration:sync` loaded the schema.
     */
    protected const int CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER = 20000;

    protected const string CONFIGURATION_KEY_CATALOG_CUSTOMER_ITEM_NUMBERS_LIMITS_MAX_ITEM_NUMBERS_PER_OWNER = 'catalog:customer_item_numbers:limits:max_item_numbers_per_owner';

    /**
     * Specification:
     * - Returns the product status values accepted for concrete product rows during CSV import.
     * - Abstract product approval statuses are not accepted for concrete product rows.
     *
     * @api
     *
     * @see \Orm\Zed\Product\Persistence\Map\SpyProductTableMap::COL_IS_ACTIVE
     *
     * @return array<string>
     */
    public function getProductConcreteStatuses(): array
    {
        return [
            static::PRODUCT_CONCRETE_STATUS_ACTIVE,
            static::PRODUCT_CONCRETE_STATUS_INACTIVE,
        ];
    }

    /**
     * Specification:
     * - Returns the concrete product status value that activates a concrete product during CSV import.
     * - Any other accepted concrete product status leaves the concrete product inactive.
     *
     * @api
     *
     * @see \Orm\Zed\Product\Persistence\Map\SpyProductTableMap::COL_IS_ACTIVE
     */
    public function getProductConcreteStatusActive(): string
    {
        return static::PRODUCT_CONCRETE_STATUS_ACTIVE;
    }

    /**
     * @api
     */
    public function getProductAttributeSynchronizationPoolName(): string
    {
        return 'synchronizationPool';
    }

    /**
     * @api
     */
    public function getEventQueueName(): ?string
    {
        return null;
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getAvailableVisibilityTypes(): array
    {
        return $this->getSharedConfig()->getAvailableVisibilityTypes();
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getDefaultVisibilityTypes(): array
    {
        return $this->getSharedConfig()->getDefaultVisibilityTypes();
    }

    /**
     * Specification:
     * - Defines whether the category CSV import writes the full locale name (`de-de`) instead of the language code (`de`)
     *   as the prefix of the category URLs.
     * - Mirrors the setting of the category module, which builds the URLs of the Back Office the same way.
     *
     * @api
     *
     * @uses \Spryker\Zed\Category\CategoryConfig::isFullLocaleNamesInUrlEnabled()
     */
    public function isFullLocaleNamesInCategoryUrlEnabled(): bool
    {
        return false;
    }

    /**
     * Specification:
     * - Returns the owner level of customer item numbers from the shared module config.
     *
     * @api
     */
    public function getCustomerItemNumberOwnerLevel(): string
    {
        return $this->getSharedConfig()->getCustomerItemNumberOwnerLevel();
    }

    /**
     * Specification:
     * - Returns the first dropped fraction digit from which an imported decimal price is rounded up.
     * - `5` rounds half up: `1.334` is imported as `1.33`, `1.335` as `1.34` for a currency with two fraction digits.
     *
     * @api
     */
    public function getPriceRoundUpFromDigit(): int
    {
        return static::PRICE_ROUND_UP_FROM_DIGIT;
    }

    /**
     * Specification:
     * - Returns the max. number of customer item numbers that one owner can have.
     * - A create above the limit fails. An update of an existing customer item number does not count.
     * - Configurable in the Back Office under (`catalog:customer_item_numbers:limits:max_item_numbers_per_owner`, default 20000).
     *
     * @api
     */
    public function getCustomerItemNumberLimitPerOwner(): int
    {
        return (int)$this->getModuleConfig(
            static::CONFIGURATION_KEY_CATALOG_CUSTOMER_ITEM_NUMBERS_LIMITS_MAX_ITEM_NUMBERS_PER_OWNER,
            static::CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER,
        );
    }

    /**
     * Specification:
     * - Returns the queue pool of the customer item number search and owner flag synchronization.
     * - The tables have no store column, so `sync:data` needs a pool to send the messages to every store.
     *
     * @api
     */
    public function getCustomerItemNumberSynchronizationPoolName(): ?string
    {
        return 'synchronizationPool';
    }
}
