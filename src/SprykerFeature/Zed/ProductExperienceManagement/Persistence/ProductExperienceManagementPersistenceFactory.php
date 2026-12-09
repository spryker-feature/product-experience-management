<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence;

use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use Orm\Zed\Customer\Persistence\SpyCustomerQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberSearchQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberStorageQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyProductAttributeStorageQuery;
use Spryker\Zed\Kernel\Persistence\AbstractPersistenceFactory;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\Propel\Mapper\CustomerItemNumberMapper;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\Propel\Mapper\ProductAttributeStorageMapper;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManager getEntityManager()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepository getRepository()
 */
class ProductExperienceManagementPersistenceFactory extends AbstractPersistenceFactory
{
    public function createProductAttributeStorageQuery(): SpyProductAttributeStorageQuery
    {
        return SpyProductAttributeStorageQuery::create();
    }

    public function createProductAttributeStorageMapper(): ProductAttributeStorageMapper
    {
        return new ProductAttributeStorageMapper();
    }

    public function createCustomerItemNumberQuery(): SpyCustomerItemNumberQuery
    {
        return SpyCustomerItemNumberQuery::create();
    }

    public function createCustomerItemNumberMapper(): CustomerItemNumberMapper
    {
        return new CustomerItemNumberMapper();
    }

    public function getCompanyPropelQuery(): SpyCompanyQuery
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::PROPEL_QUERY_COMPANY);
    }

    public function getCompanyBusinessUnitPropelQuery(): SpyCompanyBusinessUnitQuery
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::PROPEL_QUERY_COMPANY_BUSINESS_UNIT);
    }

    public function getCompanyUserPropelQuery(): SpyCompanyUserQuery
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::PROPEL_QUERY_COMPANY_USER);
    }

    public function getProductPropelQuery(): SpyProductQuery
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::PROPEL_QUERY_PRODUCT);
    }

    public function getCustomerPropelQuery(): SpyCustomerQuery
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::PROPEL_QUERY_CUSTOMER);
    }

    public function createCustomerItemNumberSearchQuery(): SpyCustomerItemNumberSearchQuery
    {
        return SpyCustomerItemNumberSearchQuery::create();
    }

    public function createCustomerItemNumberStorageQuery(): SpyCustomerItemNumberStorageQuery
    {
        return SpyCustomerItemNumberStorageQuery::create();
    }
}
