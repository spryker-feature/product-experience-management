<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerFeature\Client\ProductExperienceManagement;

use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Kernel\AbstractFactory;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\Storage\StorageClientInterface;
use Spryker\Client\Store\StoreClientInterface;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;
use Spryker\Service\Synchronization\SynchronizationServiceInterface;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberCompletionExpander;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberCompletionExpanderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberProductConcreteExpander;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberProductConcreteExpanderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberProductConcreteSearchResultExpander;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberProductConcreteSearchResultExpanderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberSearchQueryExpander;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberSearchQueryExpanderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberSuggestionExpander;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberSuggestionExpanderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor\CustomerItemNumberMatchExtractor;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Extractor\CustomerItemNumberMatchExtractorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Filter\CustomerItemNumberSpellingSuggestionFilter;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Filter\CustomerItemNumberSpellingSuggestionFilterInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\KeyGenerator\CustomerItemNumberKeyGenerator;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\KeyGenerator\CustomerItemNumberKeyGeneratorInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapper;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapperInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberSearchDocumentMapper;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberSearchDocumentMapperInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Matcher\CustomerItemNumberSearchTextMatcher;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Matcher\CustomerItemNumberSearchTextMatcherInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberCompanyUserFinder;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberCompanyUserFinderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolver;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberOwnerFlagReader;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberOwnerFlagReaderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberReader;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberSuggestionDataReader;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberSuggestionDataReaderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Searcher\CustomerItemNumberProductConcreteStorageSearcher;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Searcher\CustomerItemNumberProductConcreteStorageSearcherInterface;
use SprykerFeature\Client\ProductExperienceManagement\Reader\ProductAttributeStorageReader;
use SprykerFeature\Client\ProductExperienceManagement\Reader\ProductAttributeStorageReaderInterface;
use SprykerFeature\Client\ProductExperienceManagement\Zed\ProductExperienceManagementStub;
use SprykerFeature\Client\ProductExperienceManagement\Zed\ProductExperienceManagementStubInterface;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class ProductExperienceManagementFactory extends AbstractFactory
{
    public function createProductAttributeStorageReader(): ProductAttributeStorageReaderInterface
    {
        return new ProductAttributeStorageReader(
            $this->getSynchronizationService(),
            $this->getStorageClient(),
            $this->getUtilEncodingService(),
        );
    }

    public function getSynchronizationService(): SynchronizationServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_SYNCHRONIZATION);
    }

    public function getStorageClient(): StorageClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORAGE);
    }

    public function getUtilEncodingService(): UtilEncodingServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_UTIL_ENCODING);
    }

    public function createCustomerItemNumberReader(): CustomerItemNumberReaderInterface
    {
        return new CustomerItemNumberReader(
            $this->createCustomerItemNumberOwnerResolver(),
            $this->createCustomerItemNumberOwnerFlagReader(),
            $this->createCustomerItemNumberKeyGenerator(),
            $this->getSearchClient(),
            $this->createCustomerItemNumberSearchDocumentMapper(),
        );
    }

    public function createCustomerItemNumberCompanyUserFinder(): CustomerItemNumberCompanyUserFinderInterface
    {
        return new CustomerItemNumberCompanyUserFinder($this->getCompanyUserClient());
    }

    public function createCustomerItemNumberOwnerResolver(): CustomerItemNumberOwnerResolverInterface
    {
        return new CustomerItemNumberOwnerResolver($this->getProductExperienceManagementService());
    }

    public function createCustomerItemNumberOwnerFlagReader(): CustomerItemNumberOwnerFlagReaderInterface
    {
        return new CustomerItemNumberOwnerFlagReader($this->getStorageClient(), $this->createCustomerItemNumberKeyGenerator());
    }

    public function createCustomerItemNumberKeyGenerator(): CustomerItemNumberKeyGeneratorInterface
    {
        return new CustomerItemNumberKeyGenerator($this->getSynchronizationService());
    }

    public function createCustomerItemNumberSearchDocumentMapper(): CustomerItemNumberSearchDocumentMapperInterface
    {
        return new CustomerItemNumberSearchDocumentMapper();
    }

    public function getSearchClient(): SearchClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_SEARCH);
    }

    public function getProductExperienceManagementService(): ProductExperienceManagementServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT);
    }

    public function createCustomerItemNumberSearchQueryExpander(): CustomerItemNumberSearchQueryExpanderInterface
    {
        return new CustomerItemNumberSearchQueryExpander(
            $this->createCustomerItemNumberCompanyUserFinder(),
            $this->createCustomerItemNumberOwnerResolver(),
            $this->createCustomerItemNumberSearchTextMatcher(),
            $this->createCustomerItemNumberMatchNameMapper(),
            $this->getSynchronizationService(),
            $this->getStoreClient(),
            $this->getLocaleClient(),
        );
    }

    public function createCustomerItemNumberSearchTextMatcher(): CustomerItemNumberSearchTextMatcherInterface
    {
        return new CustomerItemNumberSearchTextMatcher(
            $this->createCustomerItemNumberOwnerFlagReader(),
            $this->getSearchClient(),
            $this->createCustomerItemNumberSearchDocumentMapper(),
            $this->getConfig(),
        );
    }

    public function createCustomerItemNumberSuggestionExpander(): CustomerItemNumberSuggestionExpanderInterface
    {
        return new CustomerItemNumberSuggestionExpander(
            $this->createCustomerItemNumberMatchExtractor(),
            $this->createCustomerItemNumberSuggestionDataReader(),
        );
    }

    public function createCustomerItemNumberCompletionExpander(): CustomerItemNumberCompletionExpanderInterface
    {
        return new CustomerItemNumberCompletionExpander($this->createCustomerItemNumberMatchExtractor());
    }

    public function createCustomerItemNumberSpellingSuggestionFilter(): CustomerItemNumberSpellingSuggestionFilterInterface
    {
        return new CustomerItemNumberSpellingSuggestionFilter($this->createCustomerItemNumberMatchExtractor());
    }

    public function createCustomerItemNumberMatchExtractor(): CustomerItemNumberMatchExtractorInterface
    {
        return new CustomerItemNumberMatchExtractor($this->createCustomerItemNumberMatchNameMapper());
    }

    public function createCustomerItemNumberMatchNameMapper(): CustomerItemNumberMatchNameMapperInterface
    {
        return new CustomerItemNumberMatchNameMapper($this->getUtilEncodingService());
    }

    public function getCompanyUserClient(): CompanyUserClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER);
    }

    public function getStoreClient(): StoreClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_STORE);
    }

    public function getLocaleClient(): LocaleClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE);
    }

    public function createCustomerItemNumberProductConcreteStorageSearcher(): CustomerItemNumberProductConcreteStorageSearcherInterface
    {
        return new CustomerItemNumberProductConcreteStorageSearcher(
            $this->getCompanyUserClient(),
            $this->createCustomerItemNumberOwnerResolver(),
            $this->createCustomerItemNumberSearchTextMatcher(),
            $this->getProductStorageClient(),
            $this->getLocaleClient(),
            $this->createCustomerItemNumberProductConcreteExpander(),
        );
    }

    public function createCustomerItemNumberSuggestionDataReader(): CustomerItemNumberSuggestionDataReaderInterface
    {
        return new CustomerItemNumberSuggestionDataReader(
            $this->createCustomerItemNumberCompanyUserFinder(),
            $this->createCustomerItemNumberOwnerResolver(),
            $this->createCustomerItemNumberOwnerFlagReader(),
            $this->createCustomerItemNumberReader(),
            $this->getProductStorageClient(),
            $this->getLocaleClient(),
            $this->getStoreClient(),
        );
    }

    public function getProductStorageClient(): ProductStorageClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_STORAGE);
    }

    public function createCustomerItemNumberProductConcreteSearchResultExpander(): CustomerItemNumberProductConcreteSearchResultExpanderInterface
    {
        return new CustomerItemNumberProductConcreteSearchResultExpander(
            $this->createCustomerItemNumberMatchExtractor(),
            $this->createCustomerItemNumberProductConcreteExpander(),
        );
    }

    public function createCustomerItemNumberProductConcreteExpander(): CustomerItemNumberProductConcreteExpanderInterface
    {
        return new CustomerItemNumberProductConcreteExpander(
            $this->getCompanyUserClient(),
            $this->createCustomerItemNumberReader(),
        );
    }

    public function createProductExperienceManagementStub(): ProductExperienceManagementStubInterface
    {
        return new ProductExperienceManagementStub($this->getZedRequestClient());
    }

    public function getZedRequestClient(): ZedRequestClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_ZED_REQUEST);
    }
}
