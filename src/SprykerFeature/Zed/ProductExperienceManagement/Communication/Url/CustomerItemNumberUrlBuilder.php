<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Url;

use Spryker\Service\UtilText\Model\Url\Url;

/**
 * The list and the edit page link to the same Back Office pages, so the routes live here and not in each
 * of them.
 */
class CustomerItemNumberUrlBuilder implements CustomerItemNumberUrlBuilderInterface
{
    /**
     * @uses \Spryker\Zed\CompanyGui\Communication\Controller\EditCompanyController::indexAction()
     */
    protected const string URL_COMPANY_VIEW = '/company-gui/edit-company/index';

    /**
     * @uses \Spryker\Zed\CompanyBusinessUnitGui\Communication\Controller\EditCompanyBusinessUnitController::indexAction()
     */
    protected const string URL_BUSINESS_UNIT_VIEW = '/company-business-unit-gui/edit-company-business-unit';

    /**
     * @uses \Spryker\Zed\Customer\Communication\Controller\ViewController::indexAction()
     */
    protected const string URL_CUSTOMER_VIEW = '/customer/view';

    /**
     * @uses \Spryker\Zed\ProductManagement\Communication\Controller\ViewController::variantAction()
     */
    protected const string URL_PRODUCT_VIEW = '/product-management/view/variant';

    /**
     * @uses \Spryker\Zed\CompanyGui\Communication\Controller\EditCompanyController::URL_PARAM_ID_COMPANY
     */
    protected const string PARAM_ID_COMPANY = 'id-company';

    /**
     * @uses \Spryker\Zed\CompanyBusinessUnitGui\Communication\Controller\EditCompanyBusinessUnitController::PARAM_ID_COMPANY_BUSINESS_UNIT
     */
    protected const string PARAM_ID_BUSINESS_UNIT = 'id-company-business-unit';

    /**
     * @uses \Spryker\Shared\Customer\CustomerConstants::PARAM_ID_CUSTOMER
     */
    protected const string PARAM_ID_CUSTOMER = 'id-customer';

    /**
     * @uses \Spryker\Zed\ProductManagement\Communication\Controller\ViewController::PARAM_ID_PRODUCT_ABSTRACT
     */
    protected const string PARAM_ID_PRODUCT_ABSTRACT = 'id-product-abstract';

    /**
     * @uses \Spryker\Zed\ProductManagement\Communication\Controller\ViewController::PARAM_ID_PRODUCT
     */
    protected const string PARAM_ID_PRODUCT = 'id-product';

    public function buildCompanyUrl(int $idCompany): string
    {
        return Url::generate(static::URL_COMPANY_VIEW, [static::PARAM_ID_COMPANY => $idCompany])->build();
    }

    public function buildBusinessUnitUrl(int $idCompanyBusinessUnit): string
    {
        return Url::generate(
            static::URL_BUSINESS_UNIT_VIEW,
            [static::PARAM_ID_BUSINESS_UNIT => $idCompanyBusinessUnit],
        )->build();
    }

    public function buildCustomerUrl(int $idCustomer): string
    {
        return Url::generate(static::URL_CUSTOMER_VIEW, [static::PARAM_ID_CUSTOMER => $idCustomer])->build();
    }

    public function buildProductUrl(int $idProductAbstract, int $idProductConcrete): string
    {
        return Url::generate(static::URL_PRODUCT_VIEW, [
            static::PARAM_ID_PRODUCT_ABSTRACT => $idProductAbstract,
            static::PARAM_ID_PRODUCT => $idProductConcrete,
        ])->build();
    }
}
