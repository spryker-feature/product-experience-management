<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Url;

interface CustomerItemNumberUrlBuilderInterface
{
    public function buildCompanyUrl(int $idCompany): string;

    public function buildBusinessUnitUrl(int $idCompanyBusinessUnit): string;

    public function buildCustomerUrl(int $idCustomer): string;

    public function buildProductUrl(int $idProductAbstract, int $idProductConcrete): string;
}
