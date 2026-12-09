<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Spryker\Service\UtilDateTime\UtilDateTimeServiceInterface;
use Spryker\Zed\Company\Business\CompanyFacadeInterface;
use Spryker\Zed\CompanyBusinessUnit\Business\CompanyBusinessUnitFacadeInterface;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Customer\Business\CustomerFacadeInterface;
use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use Spryker\Zed\Translator\Business\TranslatorFacadeInterface;
use Spryker\Zed\User\Business\UserFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\CustomerItemNumberLastChangeExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\CustomerItemNumberLastChangeExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\VisibilityAttributeFormExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\VisibilityAttributeFormExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\VisibilityAttributeTableExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander\VisibilityAttributeTableExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberStatusForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberUpdateForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider\CustomerItemNumberFormDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider\CustomerItemNumberTableFilterFormDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerItemNumberCellFormatter;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerItemNumberCellFormatterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerNameFormatter;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerNameFormatterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Mapper\CustomerItemNumberReadOnlyRowMapper;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Mapper\CustomerItemNumberReadOnlyRowMapperInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberOwnerReader;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberOwnerReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReader;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReplacementHintReader;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReplacementHintReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Updater\CustomerItemNumberStatusUpdater;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Updater\CustomerItemNumberStatusUpdaterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Url\CustomerItemNumberUrlBuilder;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Url\CustomerItemNumberUrlBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacade getFacade()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class ProductExperienceManagementCommunicationFactory extends AbstractCommunicationFactory
{
    public function createVisibilityAttributeFormExpander(): VisibilityAttributeFormExpanderInterface
    {
        return new VisibilityAttributeFormExpander(
            $this->getConfig(),
        );
    }

    public function createVisibilityAttributeTableExpander(): VisibilityAttributeTableExpanderInterface
    {
        return new VisibilityAttributeTableExpander(
            $this->getConfig(),
        );
    }

    public function createCustomerItemNumberTable(
        CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer
    ): CustomerItemNumberTable {
        return new CustomerItemNumberTable(
            $this->getCustomerItemNumberPropelQuery(),
            $this->getUtilDateTimeService(),
            $this->getConfig(),
            $this->getLocaleFacade(),
            $customerItemNumberConditionsTransfer,
            $this->createCustomerItemNumberCellFormatter(),
        );
    }

    public function createCustomerItemNumberCellFormatter(): CustomerItemNumberCellFormatterInterface
    {
        return new CustomerItemNumberCellFormatter(
            $this->createCustomerItemNumberUrlBuilder(),
            $this->createCustomerNameFormatter(),
        );
    }

    public function createCustomerItemNumberTableFilterForm(Request $request): FormInterface
    {
        $customerItemNumberTableFilterFormDataProvider = $this->createCustomerItemNumberTableFilterFormDataProvider();

        return $this->getFormFactory()->create(
            CustomerItemNumberTableFilterForm::class,
            $customerItemNumberTableFilterFormDataProvider->getData(),
            $customerItemNumberTableFilterFormDataProvider->getOptions($request),
        );
    }

    public function createCustomerItemNumberTableFilterFormDataProvider(): CustomerItemNumberTableFilterFormDataProvider
    {
        return new CustomerItemNumberTableFilterFormDataProvider(
            $this->getConfig(),
            $this->getCompanyFacade(),
            $this->getCompanyBusinessUnitFacade(),
        );
    }

    public function createCustomerItemNumberForm(Request $request): FormInterface
    {
        $customerItemNumberFormDataProvider = $this->createCustomerItemNumberFormDataProvider();

        return $this->getFormFactory()->create(
            CustomerItemNumberForm::class,
            $customerItemNumberFormDataProvider->getData(),
            $customerItemNumberFormDataProvider->getCreateOptions($request),
        );
    }

    public function createCustomerItemNumberEditForm(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
    ): FormInterface {
        return $this->getFormFactory()->create(
            CustomerItemNumberUpdateForm::class,
            $customerItemNumberTransfer,
            $this->createCustomerItemNumberFormDataProvider()->getUpdateOptions(),
        );
    }

    public function createCustomerItemNumberFormDataProvider(): CustomerItemNumberFormDataProvider
    {
        return new CustomerItemNumberFormDataProvider(
            $this->getConfig(),
            $this->createCustomerItemNumberOwnerReader(),
            $this->getProductFacade(),
        );
    }

    public function createCustomerItemNumberOwnerReader(): CustomerItemNumberOwnerReaderInterface
    {
        return new CustomerItemNumberOwnerReader(
            $this->getCompanyFacade(),
            $this->getCompanyBusinessUnitFacade(),
            $this->getCustomerFacade(),
            $this->createCustomerNameFormatter(),
        );
    }

    public function createCustomerNameFormatter(): CustomerNameFormatterInterface
    {
        return new CustomerNameFormatter();
    }

    public function createCustomerItemNumberReadOnlyRowMapper(): CustomerItemNumberReadOnlyRowMapperInterface
    {
        return new CustomerItemNumberReadOnlyRowMapper(
            $this->createCustomerItemNumberOwnerReader(),
            $this->getProductFacade(),
            $this->createCustomerItemNumberUrlBuilder(),
        );
    }

    public function getCustomerItemNumberPropelQuery(): SpyCustomerItemNumberQuery
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::PROPEL_QUERY_CUSTOMER_ITEM_NUMBER);
    }

    public function createCustomerItemNumberStatusUpdater(): CustomerItemNumberStatusUpdaterInterface
    {
        return new CustomerItemNumberStatusUpdater(
            $this->getFacade(),
            $this->createCustomerItemNumberLastChangeExpander(),
            $this->createCustomerItemNumberReader(),
        );
    }

    public function createCustomerItemNumberLastChangeExpander(): CustomerItemNumberLastChangeExpanderInterface
    {
        return new CustomerItemNumberLastChangeExpander($this->getUserFacade());
    }

    public function createCustomerItemNumberUrlBuilder(): CustomerItemNumberUrlBuilderInterface
    {
        return new CustomerItemNumberUrlBuilder();
    }

    public function createCustomerItemNumberReader(): CustomerItemNumberReaderInterface
    {
        return new CustomerItemNumberReader($this->getFacade());
    }

    public function createCustomerItemNumberReplacementHintReader(): CustomerItemNumberReplacementHintReaderInterface
    {
        return new CustomerItemNumberReplacementHintReader(
            $this->createCustomerItemNumberReader(),
            $this->createCustomerItemNumberOwnerReader(),
            $this->getTranslatorFacade(),
            $this->getConfig(),
        );
    }

    public function createCustomerItemNumberStatusForm(): FormInterface
    {
        return $this->getFormFactory()->create(CustomerItemNumberStatusForm::class);
    }

    public function getLocaleFacade(): LocaleFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_LOCALE);
    }

    public function getUtilDateTimeService(): UtilDateTimeServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_UTIL_DATE_TIME);
    }

    public function getUserFacade(): UserFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_USER);
    }

    public function getCompanyFacade(): CompanyFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_COMPANY);
    }

    public function getCompanyBusinessUnitFacade(): CompanyBusinessUnitFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_COMPANY_BUSINESS_UNIT);
    }

    public function getProductFacade(): ProductFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRODUCT);
    }

    public function getCustomerFacade(): CustomerFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_CUSTOMER);
    }

    public function getCompanyUserFacade(): CompanyUserFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_COMPANY_USER);
    }

    public function getTranslatorFacade(): TranslatorFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_TRANSLATOR);
    }
}
