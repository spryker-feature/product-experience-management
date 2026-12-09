<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter;

interface CustomerItemNumberCellFormatterInterface
{
    public function formatProduct(int $idProductAbstract, int $idProductConcrete, string $sku, string $productName): string;

    public function formatCompany(?int $idCompany, ?string $companyName): string;

    public function formatBusinessUnit(?int $idCompanyBusinessUnit, ?string $businessUnitName): string;

    public function formatCustomer(?int $idCustomer, ?string $firstName, ?string $lastName, ?string $email): string;

    public function formatValue(?string $value): string;
}
