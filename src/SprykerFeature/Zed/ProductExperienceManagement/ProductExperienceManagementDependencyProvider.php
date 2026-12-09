<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement;

use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use Orm\Zed\Customer\Persistence\SpyCustomerQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class ProductExperienceManagementDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string FACADE_PRODUCT = 'FACADE_PRODUCT';

    public const string FACADE_LOCALE = 'FACADE_LOCALE';

    public const string FACADE_STORE = 'FACADE_STORE';

    public const string FACADE_TAX = 'FACADE_TAX';

    public const string FACADE_PRICE_PRODUCT = 'FACADE_PRICE_PRODUCT';

    public const string FACADE_CURRENCY = 'FACADE_CURRENCY';

    public const string FACADE_STOCK = 'FACADE_STOCK';

    public const string FACADE_PRODUCT_IMAGE = 'FACADE_PRODUCT_IMAGE';

    public const string FACADE_PRODUCT_CATEGORY = 'FACADE_PRODUCT_CATEGORY';

    public const string FACADE_CATEGORY = 'FACADE_CATEGORY';

    public const string FACADE_SHIPMENT_TYPE = 'FACADE_SHIPMENT_TYPE';

    public const string FACADE_MERCHANT = 'FACADE_MERCHANT';

    public const string FACADE_MERCHANT_PRODUCT = 'FACADE_MERCHANT_PRODUCT';

    public const string SERVICE_UTIL_ENCODING = 'SERVICE_UTIL_ENCODING';

    public const string FACADE_EVENT_BEHAVIOR = 'FACADE_EVENT_BEHAVIOR';

    public const string FACADE_PRODUCT_ATTRIBUTE = 'FACADE_PRODUCT_ATTRIBUTE';

    public const string FACADE_PRODUCT_APPROVAL = 'FACADE_PRODUCT_APPROVAL';

    public const string SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT = 'SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT';

    public const string FACADE_COMPANY_USER = 'FACADE_COMPANY_USER';

    public const string SERVICE_SYNCHRONIZATION = 'SERVICE_SYNCHRONIZATION';

    public const string PROPEL_QUERY_COMPANY = 'PROPEL_QUERY_COMPANY';

    public const string PROPEL_QUERY_COMPANY_BUSINESS_UNIT = 'PROPEL_QUERY_COMPANY_BUSINESS_UNIT';

    public const string PROPEL_QUERY_COMPANY_USER = 'PROPEL_QUERY_COMPANY_USER';

    public const string PROPEL_QUERY_PRODUCT = 'PROPEL_QUERY_PRODUCT';

    public const string PROPEL_QUERY_CUSTOMER = 'PROPEL_QUERY_CUSTOMER';

    public const string PROPEL_QUERY_CUSTOMER_ITEM_NUMBER = 'PROPEL_QUERY_CUSTOMER_ITEM_NUMBER';

    public const string SERVICE_UTIL_DATE_TIME = 'SERVICE_UTIL_DATE_TIME';

    public const string FACADE_USER = 'FACADE_USER';

    public const string FACADE_COMPANY = 'FACADE_COMPANY';

    public const string FACADE_COMPANY_BUSINESS_UNIT = 'FACADE_COMPANY_BUSINESS_UNIT';

    public const string FACADE_TRANSLATOR = 'FACADE_TRANSLATOR';

    public const string FACADE_CUSTOMER = 'FACADE_CUSTOMER';

    public function provideBusinessLayerDependencies(Container $container): Container
    {
        $container = parent::provideBusinessLayerDependencies($container);
        $container = $this->addProductFacade($container);
        $container = $this->addLocaleFacade($container);
        $container = $this->addStoreFacade($container);
        $container = $this->addTaxFacade($container);
        $container = $this->addPriceProductFacade($container);
        $container = $this->addCurrencyFacade($container);
        $container = $this->addStockFacade($container);
        $container = $this->addProductImageFacade($container);
        $container = $this->addProductCategoryFacade($container);
        $container = $this->addCategoryFacade($container);
        $container = $this->addShipmentTypeFacade($container);
        $container = $this->addMerchantFacade($container);
        $container = $this->addMerchantProductFacade($container);
        $container = $this->addEventBehaviorFacade($container);
        $container = $this->addProductAttributeFacade($container);
        $container = $this->addProductApprovalFacade($container);
        $container = $this->addUtilEncodingService($container);
        $container = $this->addProductExperienceManagementService($container);
        $container = $this->addCompanyUserFacade($container);
        $container = $this->addSynchronizationService($container);

        return $container;
    }

    public function providePersistenceLayerDependencies(Container $container): Container
    {
        $container = parent::providePersistenceLayerDependencies($container);
        $container = $this->addCompanyPropelQuery($container);
        $container = $this->addCompanyBusinessUnitPropelQuery($container);
        $container = $this->addCompanyUserPropelQuery($container);
        $container = $this->addProductPropelQuery($container);
        $container = $this->addCustomerPropelQuery($container);

        return $container;
    }

    public function provideCommunicationLayerDependencies(Container $container): Container
    {
        $container = parent::provideCommunicationLayerDependencies($container);
        $container = $this->addEventBehaviorFacade($container);
        $container = $this->addCustomerItemNumberPropelQuery($container);
        $container = $this->addUtilDateTimeService($container);
        $container = $this->addUserFacade($container);
        $container = $this->addLocaleFacade($container);
        $container = $this->addCompanyFacade($container);
        $container = $this->addCompanyBusinessUnitFacade($container);
        $container = $this->addTranslatorFacade($container);
        $container = $this->addProductFacade($container);
        $container = $this->addCustomerFacade($container);
        $container = $this->addCompanyUserFacade($container);

        return $container;
    }

    protected function addCustomerFacade(Container $container): Container
    {
        $container->set(static::FACADE_CUSTOMER, function (Container $container) {
            return $container->getLocator()->customer()->facade();
        });

        return $container;
    }

    protected function addProductFacade(Container $container): Container
    {
        $container->set(static::FACADE_PRODUCT, function (Container $container) {
            return $container->getLocator()->product()->facade();
        });

        return $container;
    }

    protected function addLocaleFacade(Container $container): Container
    {
        $container->set(static::FACADE_LOCALE, function (Container $container) {
            return $container->getLocator()->locale()->facade();
        });

        return $container;
    }

    protected function addStoreFacade(Container $container): Container
    {
        $container->set(static::FACADE_STORE, function (Container $container) {
            return $container->getLocator()->store()->facade();
        });

        return $container;
    }

    protected function addTaxFacade(Container $container): Container
    {
        $container->set(static::FACADE_TAX, function (Container $container) {
            return $container->getLocator()->tax()->facade();
        });

        return $container;
    }

    protected function addPriceProductFacade(Container $container): Container
    {
        $container->set(static::FACADE_PRICE_PRODUCT, function (Container $container) {
            return $container->getLocator()->priceProduct()->facade();
        });

        return $container;
    }

    protected function addCurrencyFacade(Container $container): Container
    {
        $container->set(static::FACADE_CURRENCY, function (Container $container) {
            return $container->getLocator()->currency()->facade();
        });

        return $container;
    }

    protected function addStockFacade(Container $container): Container
    {
        $container->set(static::FACADE_STOCK, function (Container $container) {
            return $container->getLocator()->stock()->facade();
        });

        return $container;
    }

    protected function addProductImageFacade(Container $container): Container
    {
        $container->set(static::FACADE_PRODUCT_IMAGE, function (Container $container) {
            return $container->getLocator()->productImage()->facade();
        });

        return $container;
    }

    protected function addProductCategoryFacade(Container $container): Container
    {
        $container->set(static::FACADE_PRODUCT_CATEGORY, function (Container $container) {
            return $container->getLocator()->productCategory()->facade();
        });

        return $container;
    }

    protected function addCategoryFacade(Container $container): Container
    {
        $container->set(static::FACADE_CATEGORY, function (Container $container) {
            return $container->getLocator()->category()->facade();
        });

        return $container;
    }

    protected function addShipmentTypeFacade(Container $container): Container
    {
        $container->set(static::FACADE_SHIPMENT_TYPE, function (Container $container) {
            return $container->getLocator()->shipmentType()->facade();
        });

        return $container;
    }

    protected function addMerchantFacade(Container $container): Container
    {
        $container->set(static::FACADE_MERCHANT, function (Container $container) {
            return $container->getLocator()->merchant()->facade();
        });

        return $container;
    }

    protected function addMerchantProductFacade(Container $container): Container
    {
        $container->set(static::FACADE_MERCHANT_PRODUCT, function (Container $container) {
            return $container->getLocator()->merchantProduct()->facade();
        });

        return $container;
    }

    protected function addUtilEncodingService(Container $container): Container
    {
        $container->set(static::SERVICE_UTIL_ENCODING, function (Container $container) {
            return $container->getLocator()->utilEncoding()->service();
        });

        return $container;
    }

    protected function addEventBehaviorFacade(Container $container): Container
    {
        $container->set(static::FACADE_EVENT_BEHAVIOR, function (Container $container) {
            return $container->getLocator()->eventBehavior()->facade();
        });

        return $container;
    }

    protected function addProductAttributeFacade(Container $container): Container
    {
        $container->set(static::FACADE_PRODUCT_ATTRIBUTE, function (Container $container) {
            return $container->getLocator()->productAttribute()->facade();
        });

        return $container;
    }

    protected function addProductApprovalFacade(Container $container): Container
    {
        $container->set(static::FACADE_PRODUCT_APPROVAL, function (Container $container) {
            return $container->getLocator()->productApproval()->facade();
        });

        return $container;
    }

    protected function addProductExperienceManagementService(Container $container): Container
    {
        $container->set(static::SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT, function (Container $container) {
            return $container->getLocator()->productExperienceManagement()->service();
        });

        return $container;
    }

    protected function addCompanyPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_COMPANY, $container->factory(function (): SpyCompanyQuery {
            return SpyCompanyQuery::create();
        }));

        return $container;
    }

    protected function addCompanyBusinessUnitPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_COMPANY_BUSINESS_UNIT, $container->factory(function (): SpyCompanyBusinessUnitQuery {
            return SpyCompanyBusinessUnitQuery::create();
        }));

        return $container;
    }

    protected function addCompanyUserPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_COMPANY_USER, $container->factory(function (): SpyCompanyUserQuery {
            return SpyCompanyUserQuery::create();
        }));

        return $container;
    }

    protected function addProductPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_PRODUCT, $container->factory(function (): SpyProductQuery {
            return SpyProductQuery::create();
        }));

        return $container;
    }

    protected function addCustomerPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_CUSTOMER, $container->factory(function (): SpyCustomerQuery {
            return SpyCustomerQuery::create();
        }));

        return $container;
    }

    protected function addCustomerItemNumberPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_CUSTOMER_ITEM_NUMBER, $container->factory(function (): SpyCustomerItemNumberQuery {
            return SpyCustomerItemNumberQuery::create();
        }));

        return $container;
    }

    protected function addUtilDateTimeService(Container $container): Container
    {
        $container->set(static::SERVICE_UTIL_DATE_TIME, function (Container $container) {
            return $container->getLocator()->utilDateTime()->service();
        });

        return $container;
    }

    protected function addUserFacade(Container $container): Container
    {
        $container->set(static::FACADE_USER, function (Container $container) {
            return $container->getLocator()->user()->facade();
        });

        return $container;
    }

    protected function addCompanyUserFacade(Container $container): Container
    {
        $container->set(static::FACADE_COMPANY_USER, function (Container $container) {
            return $container->getLocator()->companyUser()->facade();
        });

        return $container;
    }

    protected function addCompanyFacade(Container $container): Container
    {
        $container->set(static::FACADE_COMPANY, function (Container $container) {
            return $container->getLocator()->company()->facade();
        });

        return $container;
    }

    protected function addCompanyBusinessUnitFacade(Container $container): Container
    {
        $container->set(static::FACADE_COMPANY_BUSINESS_UNIT, function (Container $container) {
            return $container->getLocator()->companyBusinessUnit()->facade();
        });

        return $container;
    }

    protected function addTranslatorFacade(Container $container): Container
    {
        $container->set(static::FACADE_TRANSLATOR, function (Container $container) {
            return $container->getLocator()->translator()->facade();
        });

        return $container;
    }

    protected function addSynchronizationService(Container $container): Container
    {
        $container->set(static::SERVICE_SYNCHRONIZATION, function (Container $container) {
            return $container->getLocator()->synchronization()->service();
        });

        return $container;
    }
}
