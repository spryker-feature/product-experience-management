<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerFeature\Shared\ProductExperienceManagement;

use Spryker\Shared\Kernel\AbstractSharedConfig;

class ProductExperienceManagementConfig extends AbstractSharedConfig
{
    /**
     * Specification:
     * - Defines the resource name used for product attribute storage key generation.
     *
     * @api
     */
    public const string PRODUCT_ATTRIBUTE_RESOURCE_NAME = 'product_attribute';

    /**
     * Specification:
     *  - Queue name as used for publishing merchant events.
     *
     * @api
     */
    public const string PUBLISH_PRODUCT_ATTRIBUTE = 'publish.product_attribute';

    /**
     * Specification:
     * - Defines the queue name for synchronizing product attribute data to storage.
     *
     * @api
     */
    public const string PRODUCT_ATTRIBUTE_SYNC_STORAGE_QUEUE = 'sync.storage.product_attribute';

    /**
     * Specification:
     * - Defines the error queue name for failed product attribute storage synchronization messages.
     *
     * @api
     */
    public const string PRODUCT_ATTRIBUTE_SYNC_STORAGE_ERROR_QUEUE = 'sync.storage.product_attribute.error';

    /**
     * Specification:
     * - Defines the event name used for triggering product attribute publish.
     *
     * @api
     */
    public const string PRODUCT_ATTRIBUTE_PUBLISH = 'ProductExperienceManagement.product_attribute.publish';

    /**
     * Specification:
     * - Defines the event name triggered when a product management attribute entity is created.
     *
     * @api
     */
    public const string ENTITY_SPY_PRODUCT_MANAGEMENT_ATTRIBUTE_CREATE = 'Entity.spy_product_management_attribute.create';

    /**
     * Specification:
     * - Defines the event name triggered when a product management attribute entity is updated.
     *
     * @api
     */
    public const string ENTITY_SPY_PRODUCT_MANAGEMENT_ATTRIBUTE_UPDATE = 'Entity.spy_product_management_attribute.update';

    /**
     * Specification:
     * - Represents the Product Detail Page visibility type for product attributes.
     *
     * @api
     */
    public const string VISIBILITY_TYPE_PDP = 'PDP';

    /**
     * Specification:
     * - Represents the Product Listing Page visibility type for product attributes.
     *
     * @api
     */
    public const string VISIBILITY_TYPE_PLP = 'PLP';

    /**
     * Specification:
     * - Represents the Cart visibility type for product attributes.
     *
     * @api
     */
    public const string VISIBILITY_TYPE_CART = 'Cart';

    /**
     * Specification:
     * - Represents the internal-only visibility type, meaning the attribute is not displayed to customers.
     *
     * @api
     */
    public const string VISIBILITY_TYPE_INTERNAL = 'None';

    /**
     * Specification:
     * - Request parameter with the `CustomerTransfer` of the buyer, for a search that has no client session, for example the Storefront API.
     * - The search query expander and the suggestion formatter take the company user of this customer first, and the company user of the client session when it is not set.
     *
     * @api
     *
     * @uses \Spryker\Glue\CatalogSearchRestApi\CatalogSearchRestApiConfig::REQUEST_PARAMETER_CUSTOMER
     */
    public const string REQUEST_PARAMETER_CUSTOMER = 'customer';

    /**
     * Specification:
     * - Customer item number owner level: one list of numbers per company.
     * - Owner key format: `c{idCompany}`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY = 'company';

    /**
     * Specification:
     * - Customer item number owner level: one list of numbers per company business unit.
     * - Owner key format: `bu{idCompanyBusinessUnit}`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT = 'company_business_unit';

    /**
     * Specification:
     * - Customer item number owner level: one list of numbers per customer within a company.
     * - Owner key format: `c{idCompany}-cu{idCustomer}`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER = 'customer';

    /**
     * Specification:
     * - Lists all supported customer item number owner levels.
     * - This is the only list of the levels.
     *
     * @api
     *
     * @var list<string>
     */
    public const array SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS = [
        self::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
        self::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        self::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
    ];

    /**
     * Specification:
     * - English error messages of the customer item number facade methods.
     * - The Back Office translates them with the Zed translator (`data/translation/Zed`).
     * - Yves and the Storefront API map them to glossary keys, the parameters stay the same.
     *
     * - An owner has reached the limit of item numbers. Parameter: `%limit%`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED = 'You can save max. %limit% item numbers.';

    /**
     * Specification:
     * - The owner already uses the item number (in any letter case) for another product.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE = 'This item number is already used for another product.';

    /**
     * Specification:
     * - The product concrete already has an item number of the owner.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_ALREADY_MAPPED = 'This product already has an item number.';

    /**
     * Specification:
     * - The item number is empty after trimming.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED = 'Enter an item number.';

    /**
     * Specification:
     * - The item number is longer than the maximum length. Parameter: `%max%`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG = 'The item number can have max. %max% characters.';

    /**
     * Specification:
     * - The item number has characters that the allowed-characters pattern of the item number format rule does not allow, or control characters.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_INVALID_CHARACTERS = 'The item number contains characters that are not allowed.';

    /**
     * Specification:
     * - The product concrete (ID or SKU) does not exist.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_NOT_FOUND = 'Product not found.';

    /**
     * Specification:
     * - No owner can be resolved for the item.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND = 'Owner not found.';

    /**
     * Specification:
     * - The configured owner level is not in `SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_LEVEL_NOT_SUPPORTED = 'Owner level is not supported.';

    /**
     * Specification:
     * - The mapping does not exist, or it belongs to another owner or level.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND = 'Item number not found.';

    /**
     * Specification:
     * - The company user has no permission to manage item numbers.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED = 'You are not allowed to manage item numbers.';

    /**
     * Specification:
     * - Parameter name of the limit in `CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_LIMIT = '%limit%';

    /**
     * Specification:
     * - Parameter name of the maximum length in `CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_MAX = '%max%';

    /**
     * Specification:
     * - Resource name of the customer item number search documents and of the owner flags in the key-value storage.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_RESOURCE_NAME = 'customer_item_number';

    /**
     * Specification:
     * - Search source identifier: index `{store}_customer_item_number` and the `type` param of the search synchronization.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_SOURCE_IDENTIFIER = 'customer_item_number';

    /**
     * Specification:
     * - Queue for customer item number publish events. A separate queue keeps a full republish out of the `publish` queue.
     *
     * @api
     */
    public const string PUBLISH_CUSTOMER_ITEM_NUMBER = 'publish.customer_item_number';

    /**
     * Specification:
     * - Source of a customer item number that the data import wrote.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT = 'import';

    /**
     * Specification:
     * - Source of a customer item number that a Back Office user wrote.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE = 'back_office';

    /**
     * Specification:
     * - Source of a customer item number that a storefront user wrote.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT = 'storefront';

    /**
     * Specification:
     * - Order search type that matches the customer item number stored on an order item.
     * - Offered in the storefront by `CustomerItemNumberOrderSearchTypeProviderPlugin` and resolved in Zed by
     *   `CustomerItemNumberOrderSearchQueryExpanderPlugin`.
     *
     * @api
     */
    public const string ORDER_SEARCH_TYPE_CUSTOMER_ITEM_NUMBER = 'customerItemNumber';

    /**
     * Specification:
     * - Publish event for a customer item number ID, used by `publish:trigger-events`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_PUBLISH = 'ProductExperienceManagement.customer_item_number.publish';

    /**
     * Specification:
     * - Entity event of a created customer item number.
     *
     * @api
     */
    public const string ENTITY_SPY_CUSTOMER_ITEM_NUMBER_CREATE = 'Entity.spy_customer_item_number.create';

    /**
     * Specification:
     * - Entity event of an updated customer item number.
     *
     * @api
     */
    public const string ENTITY_SPY_CUSTOMER_ITEM_NUMBER_UPDATE = 'Entity.spy_customer_item_number.update';

    /**
     * Specification:
     * - Entity event of a deleted customer item number.
     *
     * @api
     */
    public const string ENTITY_SPY_CUSTOMER_ITEM_NUMBER_DELETE = 'Entity.spy_customer_item_number.delete';

    /**
     * Specification:
     * - Queue that synchronizes `spy_customer_item_number_search` to the search.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SYNC_SEARCH_QUEUE = 'sync.search.customer_item_number';

    /**
     * Specification:
     * - Queue that synchronizes the owner flags of `spy_customer_item_number_storage` to the key-value storage.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SYNC_STORAGE_QUEUE = 'sync.storage.customer_item_number';

    /**
     * Specification:
     * - Max. number of characters of a customer item number. The Zed validation rejects longer item numbers;
     *   the search does not look up a longer search text.
     *
     * @api
     */
    public const int CUSTOMER_ITEM_NUMBER_MAX_LENGTH = 255;

    /**
     * Specification:
     * - Separates the owner key and the item number in the search field `on`. An owner key never contains it, so the item number is the text after the first separator.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR = '|';

    /**
     * Specification:
     * - Search document field: owner key, separator and item number as entered. Read back to build the item number of a match. Not used to search.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER = 'on';

    /**
     * Specification:
     * - Search document field: owner key, separator and the compact item number (lowercase, only letters and digits).
     * - The field to search: an item number written with a space, a hyphen or a dot all match the same entry,
     *   because the field holds only the lowercase letters and digits of it (`acme1002`).
     * - Keyword field, lowercase normalizer.
     *
     * @api
     *
     * @var string
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER_COMPACT = 'oc';

    /**
     * Specification:
     * - Search document field: ID of the product concrete. Short field names keep the document small.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE = 'c';

    /**
     * Specification:
     * - Search document field: ID of the product abstract.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT = 'a';

    /**
     * Specification:
     * - Search document field: SKU of the product concrete.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU = 's';

    /**
     * Specification:
     * - Type of the product CSV import job: one row per abstract or concrete product.
     *
     * @api
     */
    public const string IMPORT_TYPE_PRODUCT_CSV = 'products-csv-import';

    /**
     * Specification:
     * - Type of the simple product CSV import job: one row per product, the abstract and its concrete product at once.
     *
     * @api
     */
    public const string IMPORT_TYPE_SIMPLE_PRODUCT_CSV = 'simple-product-csv-import';

    /**
     * Specification:
     * - Step key the price format configuration is stored under in the import job configuration.
     *
     * @api
     */
    public const string PRICE_FORMAT_STEP_KEY = 'prices';

    /**
     * Specification:
     * - Key of the price format configuration of the product import and export price steps.
     *
     * @api
     */
    public const string PRICE_FORMAT_CONFIGURATION_KEY = 'price_format';

    /**
     * Specification:
     * - Price format value: decimal point, rounded half up to the currency's fraction digits, e.g. `1250.50` or `1250.505` (1250.51) for EUR, `1250.5` (1251) for JPY.
     *
     * @api
     */
    public const string PRICE_FORMAT_DECIMAL_POINT = '.';

    /**
     * Specification:
     * - Price format value: decimal comma, rounded half up to the currency's fraction digits, e.g. `1250,50` or `1250,505` (1250,51) for EUR, `1250,5` (1251) for JPY.
     *
     * @api
     */
    public const string PRICE_FORMAT_DECIMAL_COMMA = ',';

    /**
     * Specification:
     * - Price format value: amount in cents without separator, e.g. `125050`.
     *
     * @api
     */
    public const string PRICE_FORMAT_CENTS = 'none';

    /**
     * Specification:
     * - Returns available visibility types for product attributes.
     *
     * @api
     *
     * @return array<string>
     */
    public function getAvailableVisibilityTypes(): array
    {
        return [
            static::VISIBILITY_TYPE_PDP,
            static::VISIBILITY_TYPE_PLP,
            static::VISIBILITY_TYPE_CART,
        ];
    }

    /**
     * Specification:
     * - Returns default visibility types pre-selected for new product attributes.
     *
     * @api
     *
     * @return array<string>
     */
    public function getDefaultVisibilityTypes(): array
    {
        return [
            static::VISIBILITY_TYPE_PDP,
        ];
    }

    /**
     * Specification:
     * - Returns the sprintf pattern used to generate an abstract product SKU from a concrete product SKU.
     * - The `%s` placeholder is replaced with the concrete SKU.
     *
     * @api
     */
    public function getAbstractSkuPattern(): string
    {
        return '%s-abstract';
    }

    /**
     * Specification:
     * - Returns the owner level of customer item numbers.
     * - Must be one of `SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS`.
     * - A project sets the level once at installation. A change after go-live is not supported.
     *
     * @api
     */
    public function getCustomerItemNumberOwnerLevel(): string
    {
        return static::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY;
    }

    /**
     * Specification:
     * - Key suffix of a customer item number search document: `{ownerKey}:{idProductConcrete}`.
     *
     * @api
     */
    public const string CUSTOMER_ITEM_NUMBER_SEARCH_KEY_SUFFIX_PATTERN = '%s:%d';
}
