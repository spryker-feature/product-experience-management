<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerFeature\Client\ProductExperienceManagement;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\ProductAttributeStorageCollectionTransfer;
use Generated\Shared\Transfer\ProductAttributeStorageCriteriaTransfer;

interface ProductExperienceManagementClientInterface
{
    /**
     * Specification:
     * - Generates storage keys from `ProductAttributeStorageCriteriaTransfer.attributeKeys`.
     * - Fetches product attribute storage data from Redis using multi-get.
     * - Returns `ProductAttributeStorageCollectionTransfer` with `ProductAttributeStorageTransfer` objects.
     *
     * @api
     */
    public function getProductAttributeStorageCollection(
        ProductAttributeStorageCriteriaTransfer $productAttributeStorageCriteriaTransfer,
    ): ProductAttributeStorageCollectionTransfer;

    /**
     * Specification:
     * - Returns the customer item numbers of the owner of `customerItemNumberConditions.companyUser` for `customerItemNumberConditions.productConcreteIds`
     *   and/or `customerItemNumberConditions.itemNumbers`. With both conditions, an item must match both.
     * - Compares `itemNumbers` trimmed and case-insensitive, exact match only. Skips an empty item number and one longer than
     *   `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_MAX_LENGTH`.
     * - The caller resolves the company user from its own authenticated context: Yves from the session, Glue from the access token
     *   (or an additional lookup). The caller must never take it from request input.
     * - Builds the owner key from the company user and the configured owner level
     *   (`ProductExperienceManagementServiceInterface::buildCustomerItemNumberOwner()`).
     * - Ignores `customerItemNumberConditions.ownerKeys` and `idCompanyUser`: never returns item numbers of another owner.
     * - Returns an empty collection without a storage or search request when there are neither product concrete IDs nor
     *   item numbers, when the given item numbers are all skipped, without a company user, or without an owner key.
     * - Reads the owner flag `customer_item_number:{ownerKey}` with one storage request.
     *   Returns an empty collection without a search request when the flag does not exist.
     * - Otherwise reads the documents `customer_item_number:{ownerKey}:{idProductConcrete}` with one search request by IDs,
     *   or, without product concrete IDs, the documents with the given item numbers with one search request.
     * - Uses the search index of `customerItemNumberConditions.storeName` when set, else of the current store.
     * - Logs a failed search request (`SearchResponseException`, Elastica exception) at error level and returns an empty collection.
     * - Returns one item (`ownerKey`, `itemNumber`, `idProductConcrete`, `idProductAbstract`, `sku`) per product concrete with a customer item number.
     *
     * @api
     */
    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
    ): CustomerItemNumberCollectionTransfer;

    /**
     * Specification:
     * - Creates or updates the customer item numbers of the owner of `CustomerItemNumberCollectionRequest.idCompanyUser`
     *   with one Zed request.
     * - The caller takes `idCompanyUser` from its own authenticated context (Yves: the session). The caller must never take it from request input.
     * - Updates the customer item number of the product, or creates it when the product has none. Never deletes.
     * - An empty item number gives `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED`.
     * - Zed checks the company user and the permission `ManageCustomerItemNumbersPermissionPlugin`.
     * - Returns the errors of `ProductExperienceManagementFacadeInterface::saveCustomerItemNumberCollection()`.
     * - The search and the storage show the change after publish and synchronize.
     *
     * @api
     */
    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;

    /**
     * Specification:
     * - Deletes the customer item numbers of the owner of `CustomerItemNumberCollectionDeleteRequest.idCompanyUser` for `CustomerItemNumberCollectionDeleteRequest.productConcreteIds` with one Zed request.
     * - The caller takes `idCompanyUser` from its own authenticated context (Yves: the session). The caller must never take it from request input.
     * - A product concrete without a customer item number is skipped without an error.
     * - Zed checks the company user and the permission `ManageCustomerItemNumbersPermissionPlugin`.
     * - Returns the errors of `ProductExperienceManagementFacadeInterface::deleteCustomerItemNumberCollection()`.
     * - The search and the storage show the change after publish and synchronize.
     *
     * @api
     */
    public function deleteCustomerItemNumberCollection(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;
}
