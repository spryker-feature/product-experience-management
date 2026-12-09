<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerFeature\Yves\ProductExperienceManagement;

use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Client\Store\StoreClientInterface;
use Spryker\Yves\Kernel\AbstractFactory;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Expander\QuickOrderItemExpander;
use SprykerFeature\Yves\ProductExperienceManagement\Expander\QuickOrderItemExpanderInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Extractor\CartProductIdExtractor;
use SprykerFeature\Yves\ProductExperienceManagement\Extractor\CartProductIdExtractorInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Reader\CustomerItemNumberReader;
use SprykerFeature\Yves\ProductExperienceManagement\Reader\CustomerItemNumberReaderInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Reader\ProductAttributeReader;
use SprykerFeature\Yves\ProductExperienceManagement\Reader\ProductAttributeReaderInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Translator\CustomerItemNumberErrorMessageTranslator;
use SprykerFeature\Yves\ProductExperienceManagement\Translator\CustomerItemNumberErrorMessageTranslatorInterface;
use SprykerFeature\Yves\ProductExperienceManagement\Writer\CustomerItemNumberWriter;
use SprykerFeature\Yves\ProductExperienceManagement\Writer\CustomerItemNumberWriterInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class ProductExperienceManagementFactory extends AbstractFactory
{
    public function createCartProductIdExtractor(): CartProductIdExtractorInterface
    {
        return new CartProductIdExtractor();
    }

    public function createProductAttributeReader(): ProductAttributeReaderInterface
    {
        return new ProductAttributeReader(
            $this->getProductStorageClient(),
            $this->getProductExperienceManagementClient(),
            $this->getLocaleClient(),
            $this->getStoreClient(),
        );
    }

    public function createCustomerItemNumberReader(): CustomerItemNumberReaderInterface
    {
        return new CustomerItemNumberReader(
            $this->getCompanyUserClient(),
            $this->getProductExperienceManagementClient(),
        );
    }

    public function getCompanyUserClient(): CompanyUserClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER);
    }

    public function getProductStorageClient(): ProductStorageClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_STORAGE);
    }

    public function getProductExperienceManagementClient(): ProductExperienceManagementClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT);
    }

    public function getLocaleClient(): LocaleClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE);
    }

    public function getStoreClient(): StoreClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORE);
    }

    public function createQuickOrderItemExpander(): QuickOrderItemExpanderInterface
    {
        return new QuickOrderItemExpander(
            $this->getCompanyUserClient(),
            $this->getProductExperienceManagementClient(),
            $this->getProductStorageClient(),
            $this->getLocaleClient(),
        );
    }

    public function createCustomerItemNumberWriter(): CustomerItemNumberWriterInterface
    {
        return new CustomerItemNumberWriter(
            $this->getCompanyUserClient(),
            $this->getProductExperienceManagementClient(),
        );
    }

    public function createCustomerItemNumberErrorMessageTranslator(): CustomerItemNumberErrorMessageTranslatorInterface
    {
        return new CustomerItemNumberErrorMessageTranslator(
            $this->getGlossaryStorageClient(),
            $this->getLocaleClient(),
        );
    }

    public function getGlossaryStorageClient(): GlossaryStorageClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_GLOSSARY_STORAGE);
    }

    public function getCsrfTokenManager(): CsrfTokenManagerInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_FORM_CSRF_PROVIDER);
    }
}
