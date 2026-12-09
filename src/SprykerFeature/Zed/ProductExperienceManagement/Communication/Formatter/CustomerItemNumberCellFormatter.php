<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter;

use SprykerFeature\Zed\ProductExperienceManagement\Communication\Url\CustomerItemNumberUrlBuilderInterface;

/**
 * Renders the cells of the customer item number table that carry markup. The table registers these columns
 * as raw columns, so the Gui table prints their value as it stands and this is the place that has to encode
 * it. It is given plain values rather than the database row, so the column names stay with the table.
 */
class CustomerItemNumberCellFormatter implements CustomerItemNumberCellFormatterInterface
{
    /**
     * Shown wherever a cell has no value, so a row with missing data stays visible and readable instead of
     * rendering a blank cell that looks like a rendering fault.
     */
    protected const string LABEL_EMPTY_VALUE = "\u{2014}";

    protected const string FORMAT_EXTERNAL_LINK = '<a href="%s" target="_blank" rel="noopener">%s</a>';

    protected const string FORMAT_SKU_WITH_PRODUCT_NAME = '%s <span class="text-muted">(%s)</span>';

    protected const string CHARSET_HTML = 'UTF-8';

    public function __construct(
        protected CustomerItemNumberUrlBuilderInterface $customerItemNumberUrlBuilder,
        protected CustomerNameFormatterInterface $customerNameFormatter,
    ) {
    }

    public function formatProduct(int $idProductAbstract, int $idProductConcrete, string $sku, string $productName): string
    {
        $productLink = sprintf(
            static::FORMAT_EXTERNAL_LINK,
            $this->escapeHtml($this->customerItemNumberUrlBuilder->buildProductUrl($idProductAbstract, $idProductConcrete)),
            $this->escapeHtml($sku),
        );

        if ($productName === '') {
            return $productLink;
        }

        return sprintf(static::FORMAT_SKU_WITH_PRODUCT_NAME, $productLink, $this->escapeHtml($productName));
    }

    public function formatCompany(?int $idCompany, ?string $companyName): string
    {
        return $this->formatOwnerLink(
            $idCompany === null ? null : $this->customerItemNumberUrlBuilder->buildCompanyUrl($idCompany),
            $companyName,
        );
    }

    public function formatBusinessUnit(?int $idCompanyBusinessUnit, ?string $businessUnitName): string
    {
        return $this->formatOwnerLink(
            $idCompanyBusinessUnit === null
                ? null
                : $this->customerItemNumberUrlBuilder->buildBusinessUnitUrl($idCompanyBusinessUnit),
            $businessUnitName,
        );
    }

    public function formatCustomer(?int $idCustomer, ?string $firstName, ?string $lastName, ?string $email): string
    {
        return $this->formatOwnerLink(
            $idCustomer === null ? null : $this->customerItemNumberUrlBuilder->buildCustomerUrl($idCustomer),
            $this->customerNameFormatter->format($firstName, $lastName, $email),
        );
    }

    public function formatValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return static::LABEL_EMPTY_VALUE;
        }

        return $value;
    }

    /**
     * The owner page replaces the list in the same tab otherwise, and the operator loses the filters and the
     * page they were working through. A row whose owner is gone keeps its em dash and gets no link to a page
     * that would answer with "not found".
     */
    protected function formatOwnerLink(?string $url, ?string $ownerName): string
    {
        if ($url === null || $ownerName === null || $ownerName === '') {
            return static::LABEL_EMPTY_VALUE;
        }

        return sprintf(static::FORMAT_EXTERNAL_LINK, $this->escapeHtml($url), $this->escapeHtml($ownerName));
    }

    protected function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, static::CHARSET_HTML);
    }
}
