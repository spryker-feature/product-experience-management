<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Service\ProductExperienceManagement;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;

interface ProductExperienceManagementServiceInterface
{
    /**
     * Specification:
     * - Reads the customer item number owner level from the module config.
     * - Returns a new transfer with `ownerKey` and only the ids that the level needs:
     *   - `company`: requires `idCompany`, owner key `c{idCompany}`.
     *   - `company_business_unit`: requires `idCompany` and `idCompanyBusinessUnit`, owner key `bu{idCompanyBusinessUnit}`.
     *   - `customer`: requires `idCompany` and `idCustomer`, owner key `c{idCompany}-cu{idCustomer}`.
     * - Ignores an `ownerKey` in the given transfer and does not change the given transfer.
     * - Returns `ownerKey` = null when a required id is missing.
     * - Returns `ownerKey` = null and logs an error when the level is not in `SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS`. Throws no exception.
     *
     * @api
     */
    public function buildCustomerItemNumberOwner(
        CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer,
    ): CustomerItemNumberOwnerTransfer;
}
