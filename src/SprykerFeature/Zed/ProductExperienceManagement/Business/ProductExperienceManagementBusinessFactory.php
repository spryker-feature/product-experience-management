<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterDataSourceConfigurationTransfer;
use Spryker\Service\Synchronization\SynchronizationServiceInterface;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\Category\Business\CategoryFacadeInterface;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use Spryker\Zed\DataImport\Business\DataImportFactoryTrait;
use Spryker\Zed\DataImport\Business\Model\DataImporterInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\EventBehavior\Business\EventBehaviorFacadeInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;
use Spryker\Zed\Merchant\Business\MerchantFacadeInterface;
use Spryker\Zed\MerchantProduct\Business\MerchantProductFacadeInterface;
use Spryker\Zed\PriceProduct\Business\PriceProductFacadeInterface;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use Spryker\Zed\ProductApproval\Business\ProductApprovalFacadeInterface;
use Spryker\Zed\ProductAttribute\Business\ProductAttributeFacadeInterface;
use Spryker\Zed\ProductCategory\Business\ProductCategoryFacadeInterface;
use Spryker\Zed\ProductImage\Business\ProductImageFacadeInterface;
use Spryker\Zed\ShipmentType\Business\ShipmentTypeFacadeInterface;
use Spryker\Zed\Stock\Business\StockFacadeInterface;
use Spryker\Zed\Store\Business\StoreFacadeInterface;
use Spryker\Zed\Tax\Business\TaxFacadeInterface;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet\CustomerItemNumberDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Error\CustomerItemNumberImportErrorMessageBuilder;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Error\CustomerItemNumberImportErrorMessageBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver\CompanyBusinessUnitKeyImportOwnerResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver\CompanyKeyImportOwnerResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver\CustomerItemNumberImportOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver\CustomerReferenceImportOwnerResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Step\ConcreteSkuToIdStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Step\CustomerItemNumberWriterStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Step\OwnerKeyToIdStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberCreateExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberCreateExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberLastChangeExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\CustomerItemNumberLastChangeExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\InactiveCustomerItemNumberExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\InactiveCustomerItemNumberExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\PersistedCustomerItemNumberExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\PersistedCustomerItemNumberExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\ProductConcreteCustomerItemNumberExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander\ProductConcreteCustomerItemNumberExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CompanyUserCustomerItemNumberOwnerResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CompanyUserCustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberOwnerFlagWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberOwnerFlagWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberSearchDeleter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberSearchDeleterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberSearchMapper;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberSearchMapperInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberSearchWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher\CustomerItemNumberSearchWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberAccessValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberAccessValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\CustomerItemNumberValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\CustomerItemNumberExistenceValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\CustomerItemNumberValidatorRuleInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\ItemNumberFormatValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\ItemNumberUniquenessValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\OwnerLevelValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\OwnerLimitValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\OwnerValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\ProductConcreteValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\ProductUniquenessValidatorRule;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberCollectionPersister;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberCollectionPersisterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberCreator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberDeleter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberDeleterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberImportWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberImportWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberSaver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberSaverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberUpdater;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberUpdaterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\UniqueConstraintViolationChecker;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\UniqueConstraintViolationCheckerInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Expander\ProductAttributeVisibilityExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Expander\ProductAttributeVisibilityExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Export\DataProvider\ProductCsvExportDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Export\PlaceholderProvider\ProductCsvExportPlaceholderProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvCategoryExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvCoreExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvImageExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvLocalizedAttributesExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvMerchantExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvPriceExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvShipmentTypeExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvStockExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvStoreExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ExportStep\ProductCsv\ProductCsvUrlExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportAbstractLocalizedAttributesStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportAbstractStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportAbstractStoreStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportAvailabilityUpdater;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportAvailabilityUpdaterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportCategoryStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportClassStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportConcreteLocalizedAttributesStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportConcreteStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportImageStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportMerchantStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportPriceStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportPriceStoreStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportSearchStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportShipmentTypeStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportStockStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ImportStep\ProductCsvImport\ProductCsvImportUrlStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Sales\CustomerItemNumberOrderSearchQueryExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Sales\CustomerItemNumberOrderSearchQueryExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Sales\SalesOrderCustomerItemNumberExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Sales\SalesOrderCustomerItemNumberExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Writer\ProductAttributeStorageWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Writer\ProductAttributeStorageWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface getRepository()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManagerInterface getEntityManager()
 *
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
class ProductExperienceManagementBusinessFactory extends AbstractBusinessFactory
{
    use DataImportFactoryTrait;

    protected const string MODULE_NAME = 'ProductExperienceManagement';

    protected const string IMPORT_DIRECTORY = '/data/import/';

    protected const string CUSTOMER_ITEM_NUMBER_IMPORT_FILE_NAME = 'customer_item_number.csv';

    public function createExportPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return new ProductCsvExportPlaceholderProvider(
            $this->getStoreFacade(),
            $this->getLocaleFacade(),
            $this->getPriceProductFacade(),
            $this->getStockFacade(),
        );
    }

    public function createProductCsvExportDataProvider(): ProductCsvExportDataProvider
    {
        return new ProductCsvExportDataProvider();
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function createProductCsvExportSteps(): array
    {
        return [
            $this->createProductCsvCoreExportStep(),
            $this->createProductCsvStoreExportStep(),
            $this->createProductCsvCategoryExportStep(),
            $this->createProductCsvMerchantExportStep(),
            $this->createProductCsvLocalizedAttributesExportStep(),
            $this->createProductCsvUrlExportStep(),
            $this->createProductCsvPriceExportStep(),
            $this->createProductCsvStockExportStep(),
            $this->createProductCsvShipmentTypeExportStep(),
            $this->createProductCsvImageExportStep(),
        ];
    }

    public function createProductCsvCoreExportStep(): ExportStepInterface
    {
        return new ProductCsvCoreExportStep();
    }

    public function createProductCsvStoreExportStep(): ExportStepInterface
    {
        return new ProductCsvStoreExportStep();
    }

    public function createProductCsvCategoryExportStep(): ExportStepInterface
    {
        return new ProductCsvCategoryExportStep();
    }

    public function createProductCsvMerchantExportStep(): ExportStepInterface
    {
        return new ProductCsvMerchantExportStep();
    }

    public function createProductCsvLocalizedAttributesExportStep(): ExportStepInterface
    {
        return new ProductCsvLocalizedAttributesExportStep($this->getUtilEncodingService());
    }

    public function createProductCsvUrlExportStep(): ExportStepInterface
    {
        return new ProductCsvUrlExportStep();
    }

    public function createProductCsvPriceExportStep(): ExportStepInterface
    {
        return new ProductCsvPriceExportStep();
    }

    public function createProductCsvStockExportStep(): ExportStepInterface
    {
        return new ProductCsvStockExportStep();
    }

    public function createProductCsvShipmentTypeExportStep(): ExportStepInterface
    {
        return new ProductCsvShipmentTypeExportStep();
    }

    public function createProductCsvImageExportStep(): ExportStepInterface
    {
        return new ProductCsvImageExportStep();
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function createProductCsvImportSteps(): array
    {
        return [
            $this->createProductCsvImportAbstractStep(),
            $this->createProductCsvImportConcreteStep(),
            $this->createProductCsvImportAbstractLocalizedAttributesStep(),
            $this->createProductCsvImportConcreteLocalizedAttributesStep(),
            $this->createProductCsvImportAbstractStoreStep(),
            $this->createProductCsvImportUrlStep(),
            $this->createProductCsvImportPriceStep(),
            $this->createProductCsvImportPriceStoreStep(),
            $this->createProductCsvImportStockStep(),
            $this->createProductCsvImportSearchStep(),
            $this->createProductCsvImportImageStep(),
            $this->createProductCsvImportShipmentTypeStep(),
            $this->createProductCsvImportClassStep(),
            $this->createProductCsvImportCategoryStep(),
            $this->createProductCsvImportMerchantStep(),
        ];
    }

    public function createProductCsvImportAbstractStep(): ProductCsvImportAbstractStep
    {
        return new ProductCsvImportAbstractStep($this->getUtilEncodingService(), $this->getProductApprovalFacade());
    }

    public function createProductCsvImportConcreteStep(): ImportStepInterface
    {
        return new ProductCsvImportConcreteStep($this->getConfig(), $this->getUtilEncodingService());
    }

    public function createProductCsvImportAbstractLocalizedAttributesStep(): ImportStepInterface
    {
        return new ProductCsvImportAbstractLocalizedAttributesStep($this->getUtilEncodingService());
    }

    public function createProductCsvImportConcreteLocalizedAttributesStep(): ImportStepInterface
    {
        return new ProductCsvImportConcreteLocalizedAttributesStep($this->getUtilEncodingService());
    }

    public function createProductCsvImportAbstractStoreStep(): ImportStepInterface
    {
        return new ProductCsvImportAbstractStoreStep();
    }

    public function createProductCsvImportUrlStep(): ImportStepInterface
    {
        return new ProductCsvImportUrlStep($this->getProductFacade());
    }

    public function createProductCsvImportPriceStep(): ImportStepInterface
    {
        return new ProductCsvImportPriceStep();
    }

    public function createProductCsvImportPriceStoreStep(): ImportStepInterface
    {
        return new ProductCsvImportPriceStoreStep();
    }

    public function createProductCsvImportStockStep(): ImportStepInterface
    {
        return new ProductCsvImportStockStep($this->createProductCsvImportAvailabilityUpdater());
    }

    public function createProductCsvImportAvailabilityUpdater(): ProductCsvImportAvailabilityUpdaterInterface
    {
        return new ProductCsvImportAvailabilityUpdater($this->getStoreFacade(), $this->getStockFacade());
    }

    public function createProductCsvImportSearchStep(): ImportStepInterface
    {
        return new ProductCsvImportSearchStep();
    }

    public function createProductCsvImportImageStep(): ImportStepInterface
    {
        return new ProductCsvImportImageStep();
    }

    public function createProductCsvImportShipmentTypeStep(): ImportStepInterface
    {
        return new ProductCsvImportShipmentTypeStep();
    }

    public function createProductCsvImportClassStep(): ImportStepInterface
    {
        return new ProductCsvImportClassStep();
    }

    public function createProductCsvImportCategoryStep(): ImportStepInterface
    {
        return new ProductCsvImportCategoryStep();
    }

    public function createProductCsvImportMerchantStep(): ImportStepInterface
    {
        return new ProductCsvImportMerchantStep();
    }

    public function createProductAttributeStorageWriter(): ProductAttributeStorageWriterInterface
    {
        return new ProductAttributeStorageWriter(
            $this->getProductAttributeFacade(),
            $this->getEventBehaviorFacade(),
            $this->getEntityManager(),
        );
    }

    public function getProductFacade(): ProductFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRODUCT);
    }

    public function getLocaleFacade(): LocaleFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_LOCALE);
    }

    public function getStoreFacade(): StoreFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_STORE);
    }

    public function getTaxFacade(): TaxFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_TAX);
    }

    public function getPriceProductFacade(): PriceProductFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRICE_PRODUCT);
    }

    public function getCurrencyFacade(): CurrencyFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_CURRENCY);
    }

    public function getStockFacade(): StockFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_STOCK);
    }

    public function getProductImageFacade(): ProductImageFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRODUCT_IMAGE);
    }

    public function getProductCategoryFacade(): ProductCategoryFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRODUCT_CATEGORY);
    }

    public function getCategoryFacade(): CategoryFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_CATEGORY);
    }

    public function getShipmentTypeFacade(): ShipmentTypeFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_SHIPMENT_TYPE);
    }

    public function getMerchantFacade(): MerchantFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_MERCHANT);
    }

    public function getMerchantProductFacade(): MerchantProductFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_MERCHANT_PRODUCT);
    }

    public function getEventBehaviorFacade(): EventBehaviorFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_EVENT_BEHAVIOR);
    }

    public function getProductAttributeFacade(): ProductAttributeFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRODUCT_ATTRIBUTE);
    }

    public function getProductApprovalFacade(): ProductApprovalFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_PRODUCT_APPROVAL);
    }

    public function getUtilEncodingService(): UtilEncodingServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_UTIL_ENCODING);
    }

    public function createProductAttributeVisibilityExpander(): ProductAttributeVisibilityExpanderInterface
    {
        return new ProductAttributeVisibilityExpander();
    }

    public function createCustomerItemNumberReader(): CustomerItemNumberReaderInterface
    {
        return new CustomerItemNumberReader(
            $this->getRepository(),
            $this->getConfig(),
            $this->createCompanyUserCustomerItemNumberOwnerResolver(),
        );
    }

    public function createCustomerItemNumberCreator(): CustomerItemNumberCreatorInterface
    {
        return new CustomerItemNumberCreator(
            $this->createCustomerItemNumberNormalizer(),
            $this->createProductConcreteCustomerItemNumberExpander(),
            $this->createCustomerItemNumberCreateValidator(),
            $this->createCustomerItemNumberCollectionPersister(),
            $this->getEntityManager(),
            $this->createCustomerItemNumberAccessValidator(),
            $this->createCustomerItemNumberCreateExpander(),
        );
    }

    public function createCustomerItemNumberUpdater(): CustomerItemNumberUpdaterInterface
    {
        return new CustomerItemNumberUpdater(
            $this->createCustomerItemNumberNormalizer(),
            $this->createPersistedCustomerItemNumberExpander(),
            $this->createCustomerItemNumberUpdateValidator(),
            $this->createCustomerItemNumberCollectionPersister(),
            $this->getEntityManager(),
            $this->createCustomerItemNumberAccessValidator(),
            $this->createCustomerItemNumberLastChangeExpander(),
        );
    }

    public function createCustomerItemNumberDeleter(): CustomerItemNumberDeleterInterface
    {
        return new CustomerItemNumberDeleter(
            $this->createCustomerItemNumberNormalizer(),
            $this->createCustomerItemNumberReader(),
            $this->createCustomerItemNumberDeleteValidator(),
            $this->createCustomerItemNumberCollectionPersister(),
            $this->getEntityManager(),
            $this->createCompanyUserCustomerItemNumberOwnerResolver(),
            $this->createCustomerItemNumberAccessValidator(),
            $this->createCustomerItemNumberErrorCreator(),
            $this->createCustomerItemNumberLastChangeExpander(),
        );
    }

    public function createCustomerItemNumberSaver(): CustomerItemNumberSaverInterface
    {
        return new CustomerItemNumberSaver(
            $this->createCustomerItemNumberReader(),
            $this->createCustomerItemNumberCreator(),
            $this->createCustomerItemNumberUpdater(),
            $this->getProductFacade(),
            $this->createCustomerItemNumberOwnerResolver(),
            $this->createCompanyUserCustomerItemNumberOwnerResolver(),
        );
    }

    public function createCustomerItemNumberNormalizer(): CustomerItemNumberNormalizerInterface
    {
        return new CustomerItemNumberNormalizer();
    }

    public function createProductConcreteCustomerItemNumberExpander(): ProductConcreteCustomerItemNumberExpanderInterface
    {
        return new ProductConcreteCustomerItemNumberExpander($this->getProductFacade());
    }

    public function createCustomerItemNumberCreateExpander(): CustomerItemNumberCreateExpanderInterface
    {
        return new CustomerItemNumberCreateExpander(
            $this->createInactiveCustomerItemNumberExpander(),
            $this->createCustomerItemNumberLastChangeExpander(),
        );
    }

    public function createInactiveCustomerItemNumberExpander(): InactiveCustomerItemNumberExpanderInterface
    {
        return new InactiveCustomerItemNumberExpander($this->createCustomerItemNumberReader());
    }

    public function createCustomerItemNumberLastChangeExpander(): CustomerItemNumberLastChangeExpanderInterface
    {
        return new CustomerItemNumberLastChangeExpander($this->getCompanyUserFacade(), $this->getRepository());
    }

    public function createPersistedCustomerItemNumberExpander(): PersistedCustomerItemNumberExpanderInterface
    {
        return new PersistedCustomerItemNumberExpander($this->createCustomerItemNumberReader());
    }

    public function createCustomerItemNumberOwnerResolver(): CustomerItemNumberOwnerResolverInterface
    {
        return new CustomerItemNumberOwnerResolver(
            $this->getProductExperienceManagementService(),
            $this->getRepository(),
            $this->getConfig(),
        );
    }

    public function createCustomerItemNumberCreateValidator(): CustomerItemNumberValidatorInterface
    {
        return new CustomerItemNumberValidator([
            $this->createOwnerLevelValidatorRule(),
            $this->createOwnerValidatorRule(),
            $this->createProductConcreteValidatorRule(),
            $this->createItemNumberFormatValidatorRule(),
            $this->createItemNumberUniquenessValidatorRule(),
            $this->createProductUniquenessValidatorRule(),
            $this->createOwnerLimitValidatorRule(),
        ]);
    }

    public function createCustomerItemNumberUpdateValidator(): CustomerItemNumberValidatorInterface
    {
        return new CustomerItemNumberValidator([
            $this->createOwnerLevelValidatorRule(),
            $this->createCustomerItemNumberExistenceValidatorRule(),
            $this->createItemNumberFormatValidatorRule(),
            $this->createItemNumberUniquenessValidatorRule(),
        ]);
    }

    public function createCustomerItemNumberDeleteValidator(): CustomerItemNumberValidatorInterface
    {
        return new CustomerItemNumberValidator([
            $this->createOwnerLevelValidatorRule(),
            $this->createCustomerItemNumberExistenceValidatorRule(),
        ]);
    }

    public function createOwnerLevelValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new OwnerLevelValidatorRule($this->getConfig(), $this->createCustomerItemNumberErrorCreator());
    }

    public function createOwnerValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new OwnerValidatorRule($this->createCustomerItemNumberErrorCreator());
    }

    public function createProductConcreteValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new ProductConcreteValidatorRule($this->getRepository(), $this->createCustomerItemNumberErrorCreator());
    }

    public function createItemNumberFormatValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new ItemNumberFormatValidatorRule($this->createCustomerItemNumberErrorCreator());
    }

    public function createItemNumberUniquenessValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new ItemNumberUniquenessValidatorRule($this->createCustomerItemNumberReader(), $this->createCustomerItemNumberErrorCreator());
    }

    public function createProductUniquenessValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new ProductUniquenessValidatorRule($this->createCustomerItemNumberReader(), $this->createCustomerItemNumberErrorCreator());
    }

    public function createOwnerLimitValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new OwnerLimitValidatorRule($this->getRepository(), $this->getConfig(), $this->createCustomerItemNumberErrorCreator());
    }

    public function createCustomerItemNumberExistenceValidatorRule(): CustomerItemNumberValidatorRuleInterface
    {
        return new CustomerItemNumberExistenceValidatorRule($this->createCustomerItemNumberReader(), $this->createCustomerItemNumberErrorCreator());
    }

    public function createCustomerItemNumberCollectionPersister(): CustomerItemNumberCollectionPersisterInterface
    {
        return new CustomerItemNumberCollectionPersister(
            $this->createUniqueConstraintViolationChecker(),
            $this->createCustomerItemNumberErrorCreator(),
        );
    }

    public function createUniqueConstraintViolationChecker(): UniqueConstraintViolationCheckerInterface
    {
        return new UniqueConstraintViolationChecker();
    }

    public function createCustomerItemNumberErrorCreator(): CustomerItemNumberErrorCreatorInterface
    {
        return new CustomerItemNumberErrorCreator();
    }

    public function getProductExperienceManagementService(): ProductExperienceManagementServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT);
    }

    public function getCustomerItemNumberDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterInterface {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface $dataImporter */
        $dataImporter = $dataImporterConfigurationTransfer !== null
            ? $this->getDataImportFactory()->getCsvDataImporterFromConfig($dataImporterConfigurationTransfer)
            : $this->getCsvDataImporterFromConfig($this->createCustomerItemNumberDataImporterDataSourceConfiguration());

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createTransactionAwareDataSetStepBroker();
        $dataSetStepBroker
            ->addStep($this->createOwnerKeyToIdStep())
            ->addStep($this->createConcreteSkuToIdStep())
            ->addStep($this->createCustomerItemNumberWriterStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);

        return $dataImporter;
    }

    public function createOwnerKeyToIdStep(): DataImportStepInterface
    {
        return new OwnerKeyToIdStep($this->getConfig(), $this->getCustomerItemNumberImportOwnerResolvers());
    }

    /**
     * @return array<string, \SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver\CustomerItemNumberImportOwnerResolverInterface>
     */
    public function getCustomerItemNumberImportOwnerResolvers(): array
    {
        return [
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY => $this->createCompanyKeyImportOwnerResolver(),
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT => $this->createCompanyBusinessUnitKeyImportOwnerResolver(),
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER => $this->createCustomerReferenceImportOwnerResolver(),
        ];
    }

    public function createCompanyKeyImportOwnerResolver(): CustomerItemNumberImportOwnerResolverInterface
    {
        return new CompanyKeyImportOwnerResolver($this->getRepository());
    }

    public function createCompanyBusinessUnitKeyImportOwnerResolver(): CustomerItemNumberImportOwnerResolverInterface
    {
        return new CompanyBusinessUnitKeyImportOwnerResolver($this->getRepository());
    }

    public function createCustomerReferenceImportOwnerResolver(): CustomerItemNumberImportOwnerResolverInterface
    {
        return new CustomerReferenceImportOwnerResolver($this->getRepository());
    }

    public function createConcreteSkuToIdStep(): DataImportStepInterface
    {
        return new ConcreteSkuToIdStep($this->getProductFacade());
    }

    public function createCustomerItemNumberDataImporterDataSourceConfiguration(): DataImporterDataSourceConfigurationTransfer
    {
        return (new DataImporterDataSourceConfigurationTransfer())
            ->setImportType(CustomerItemNumberDataSetInterface::IMPORT_TYPE)
            ->setFileName(static::CUSTOMER_ITEM_NUMBER_IMPORT_FILE_NAME)
            ->setModuleName(static::MODULE_NAME)
            ->setDirectory(static::IMPORT_DIRECTORY);
    }

    public function createCustomerItemNumberWriterStep(): DataImportStepInterface
    {
        return new CustomerItemNumberWriterStep(
            $this->createCustomerItemNumberImportWriter(),
            $this->createCustomerItemNumberImportErrorMessageBuilder(),
        );
    }

    public function createCustomerItemNumberImportErrorMessageBuilder(): CustomerItemNumberImportErrorMessageBuilderInterface
    {
        return new CustomerItemNumberImportErrorMessageBuilder();
    }

    public function createCustomerItemNumberImportWriter(): CustomerItemNumberImportWriterInterface
    {
        return new CustomerItemNumberImportWriter(
            $this->getProductExperienceManagementService(),
            $this->createCustomerItemNumberReader(),
            $this->createCustomerItemNumberCreator(),
            $this->createCustomerItemNumberUpdater(),
            $this->createCustomerItemNumberOwnerResolver(),
        );
    }

    public function createCompanyUserCustomerItemNumberOwnerResolver(): CompanyUserCustomerItemNumberOwnerResolverInterface
    {
        return new CompanyUserCustomerItemNumberOwnerResolver(
            $this->getCompanyUserFacade(),
            $this->getProductExperienceManagementService(),
        );
    }

    public function createCustomerItemNumberAccessValidator(): CustomerItemNumberAccessValidatorInterface
    {
        return new CustomerItemNumberAccessValidator($this->createCustomerItemNumberErrorCreator());
    }

    public function createSalesOrderCustomerItemNumberExpander(): SalesOrderCustomerItemNumberExpanderInterface
    {
        return new SalesOrderCustomerItemNumberExpander(
            $this->getProductExperienceManagementService(),
            $this->createCustomerItemNumberReader(),
        );
    }

    public function createCustomerItemNumberOrderSearchQueryExpander(): CustomerItemNumberOrderSearchQueryExpanderInterface
    {
        return new CustomerItemNumberOrderSearchQueryExpander();
    }

    public function getCompanyUserFacade(): CompanyUserFacadeInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::FACADE_COMPANY_USER);
    }

    public function createCustomerItemNumberSearchWriter(): CustomerItemNumberSearchWriterInterface
    {
        return new CustomerItemNumberSearchWriter(
            $this->getEventBehaviorFacade(),
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createCustomerItemNumberSearchMapper(),
            $this->createCustomerItemNumberOwnerFlagWriter(),
        );
    }

    public function createCustomerItemNumberSearchDeleter(): CustomerItemNumberSearchDeleterInterface
    {
        return new CustomerItemNumberSearchDeleter(
            $this->getEventBehaviorFacade(),
            $this->getRepository(),
            $this->getEntityManager(),
            $this->createCustomerItemNumberSearchMapper(),
            $this->createCustomerItemNumberOwnerFlagWriter(),
        );
    }

    public function createCustomerItemNumberSearchMapper(): CustomerItemNumberSearchMapperInterface
    {
        return new CustomerItemNumberSearchMapper($this->getSynchronizationService());
    }

    public function createCustomerItemNumberOwnerFlagWriter(): CustomerItemNumberOwnerFlagWriterInterface
    {
        return new CustomerItemNumberOwnerFlagWriter($this->getRepository(), $this->getEntityManager());
    }

    public function getSynchronizationService(): SynchronizationServiceInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::SERVICE_SYNCHRONIZATION);
    }
}
