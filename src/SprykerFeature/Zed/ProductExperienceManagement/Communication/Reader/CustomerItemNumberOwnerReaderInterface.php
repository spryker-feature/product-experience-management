<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader;

interface CustomerItemNumberOwnerReaderInterface
{
    public function findCompanyName(?int $idCompany): ?string;

    public function findBusinessUnitName(?int $idCompanyBusinessUnit): ?string;

    /**
     * The name carries the email, because two customers of a company can share a name.
     */
    public function findCustomerName(?int $idCustomer): ?string;
}
