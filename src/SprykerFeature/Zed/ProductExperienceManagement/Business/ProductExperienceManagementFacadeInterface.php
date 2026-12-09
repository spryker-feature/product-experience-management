<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;

interface ProductExperienceManagementFacadeInterface
{
    /**
     * Specification:
     * - Returns available visibility types for product attributes (e.g. PDP, PLP, Cart).
     *
     * @api
     *
     * @return array<string>
     */
    public function getAvailableVisibilityTypes(): array;

    /**
     * Specification:
     * - Returns customer item numbers by `CustomerItemNumberCriteria.customerItemNumberConditions`:
     *   `customerItemNumberIds`, `ownerKeys`, `companyIds`, `productConcreteIds`, `skus`,
     *   `itemNumbers` (exact, trimmed, case-insensitive).
     * - With `conditions.idCompanyUser` (storefront): returns only the customer item numbers of the owner of this company user;
     *   returns an empty collection for a missing or inactive company user.
     * - Returns only customer item numbers of the configured owner level.
     * - Returns an empty collection when the configured owner level is not supported.
     * - Expands each customer item number with the concrete product SKU.
     * - Filters by `isActive` (true: active rows, false: inactive rows, null: both), `sources`, `businessUnitIds`, `customerIds`.
     * - Each customer item number has `isActive`, `source` and `updatedBy`. `itemNumber` keeps the last value, also for an inactive row.
     * - Sorts by `CustomerItemNumberCriteria.sortCollection`. Supported fields: `idCustomerItemNumber`, `ownerKey`,
     *   `idCompany`, `idProductConcrete`, `sku`, `itemNumber`, `createdAt`, `updatedAt`. Other fields are ignored.
     *   `idCustomerItemNumber` ascending is always the last sort key, so pages are stable.
     * - Paginates by `CustomerItemNumberCriteria.pagination` (`limit` + `offset`, or `page` + `maxPerPage`) and returns `nbResults`.
     *
     * @api
     */
    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
    ): CustomerItemNumberCollectionTransfer;

    /**
     * Specification:
     * - Removes the customer item numbers with `CustomerItemNumberCollectionDeleteRequest.customerItemNumberIds` from the owner of `idCompanyUser`.
     * - Never deletes the row. Sets it inactive (`isActive` false) with `source` storefront and `updatedBy` = the name of the customer of the company user. The number keeps its value.
     * - Requires `CustomerItemNumberCollectionDeleteRequest.idCompanyUser`. A missing or inactive company user gives
     *   `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND` for every requested id and changes nothing.
     * - With `CustomerItemNumberCollectionDeleteRequest.productConcreteIds` takes the active customer item numbers of the owner for these product concretes and ignores `customerItemNumberIds`.
     * - A product concrete without an active customer item number of the owner is skipped without an error: the end state "no number" is already reached.
     * - Checks the company user and the permission `ManageCustomerItemNumbersPermissionPlugin` like `saveCustomerItemNumberCollection()`.
     * - A customer item number of another owner or of another owner level gives `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND`, and so does an unknown id.
     * - With `productConcreteIds` each error has `entityIdentifier` = the index of the product concrete in `productConcreteIds`. The permission check covers the products that have a number.
     * - Otherwise each error has `entityIdentifier` = the index of the id in `customerItemNumberIds`.
     * - Same transactional rules as `saveCustomerItemNumberCollection()`.
     * - Returns the deactivated customer item numbers.
     * - Must not run inside an open database transaction of the caller: a caught unique index violation rolls back the
     *   inner transaction, which makes the outer transaction uncommittable (Propel marks the connection as uncommittable,
     *   and PostgreSQL aborts the outer transaction).
     *
     * @api
     */
    public function deleteCustomerItemNumberCollection(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;

    /**
     * Specification:
     * - Creates or updates customer item numbers in one call. Serves the storefront and the Back Office.
     * - Resolves the owner of each item by the configured owner level. With `CustomerItemNumberCollectionRequest.idCompanyUser`
     *   (storefront) every item takes the owner of that company user. Without it each item takes the owner it names through
     *   `CustomerItemNumber.idCompany`, `CustomerItemNumber.idCompanyBusinessUnit` and `CustomerItemNumber.idCustomer`.
     * - Gives `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND` for an item whose owner does not resolve, and saves that item not at all.
     * - Without `idCompanyUser` (Back Office), one change is still saved for an item whose owner does not resolve: an item that names
     *   a stored row through `CustomerItemNumber.idCustomerItemNumber`, sets `isActive` false and keeps the stored `itemNumber`
     *   deactivates that row. This switches off a row whose owner stopped existing, e.g. a customer whose company user was removed.
     * - Looks for the current customer item number of the resolved owner of the item only. A row of another owner is never found and never changed.
     * - A batch may mix owners. Each item collides only with the rows of its own owner.
     * - With `idCompanyUser` (storefront): checks the company user and the permission `ManageCustomerItemNumbersPermissionPlugin`.
     * - Without `idCompanyUser` (Back Office): does not check the permission. The caller authorizes the operator.
     * - Expects `CustomerItemNumber.idProductConcrete` or `CustomerItemNumber.sku` and `CustomerItemNumber.itemNumber` for each item.
     * - An active customer item number of the product exists: changes its item number.
     * - An inactive customer item number of the product exists, or none exists: creates it. The create reactivates the inactive row and checks the limit per owner.
     * - On an update, changes `isActive` only when the item names it. An item that does not name it keeps the stored status.
     * - With `idCompanyUser` (storefront): sets `source` storefront and `updatedBy` to the name of the customer of the company user. Given values are overwritten.
     * - Keeps the given `isActive` whoever the caller is. On a create a missing `isActive` becomes true.
     * - Without `idCompanyUser`: keeps the given `source` and `updatedBy`. A missing `source` becomes `back_office`, on a create and on an update alike.
     * - Without `idCompanyUser`: a missing `updatedBy` is stored as `null`. Naming the user of the change is the caller's responsibility.
     * - An item names a field when it carries a value for it. A value read from the database and passed back unchanged counts as named.
     * - Never deletes. An empty item number gives `ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED` and keeps the existing customer item number.
     * - Runs the updates, then the creates. Each of the two runs in its own transaction.
     * - `isTransactional` applies to each of the two separately. The two are not saved together in one transaction.
     * - Each error has `entityIdentifier` = the index of the item in the request.
     * - Returns the customer item numbers indexed by the index of the item in the request.
     * - Must not run inside an open database transaction of the caller: a caught unique index violation rolls back the
     *   inner transaction, which makes the outer transaction uncommittable (Propel marks the connection as uncommittable,
     *   and PostgreSQL aborts the outer transaction).
     *
     * @api
     */
    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer;
}
