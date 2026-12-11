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
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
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
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\Category\CategoryExportDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\Product\ProductExportDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\SimpleProduct\SimpleProductExportDataProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Category\CategoryCoreExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Category\CategoryImageExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductCategoryExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductCoreExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductImageExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductLocalizedAttributesExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductMerchantExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductPriceExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductShipmentTypeExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductStockExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductStoreExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\ProductUrlExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\SimpleProduct\SimpleProductCollapseExportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\PlaceholderProvider\Category\CategoryPlaceholderProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\PlaceholderProvider\Product\ProductExportPlaceholderProvider;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryUrlPathBuilder;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryUrlPathBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryValidRowBuilder;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryValidRowBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category\CategoryPublishEventExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category\CategoryPublishEventExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category\CategoryImageStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category\CategoryValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category\CategoryWriteStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractImageStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractLocalizedAttributesStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractPriceStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractPriceStoreStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractStoreStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAvailabilityUpdater;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAvailabilityUpdaterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductCategoryStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductClassStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductConcreteImageStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductConcreteLocalizedAttributesStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductConcretePriceStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductConcretePriceStoreStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductConcreteStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductMerchantStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductPriceValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductSearchStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductShipmentTypeStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductStockStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductUrlStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\SimpleProduct\SimpleProductValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryValidationBatchReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryValidationBatchReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\PriceGroupReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\PriceGroupReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductImageSetReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductImageSetReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReader;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryStoreResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryStoreResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolver;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryNameValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryNameValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryParentValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryParentValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryStoreValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryStoreValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryUrlValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryUrlValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValidationResultBuilder;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValidationResultBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValueFormatValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryValueFormatValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductAbstractReferenceValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductCategoryValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductClassValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductCoreValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductImageValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductMerchantValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductShipmentTypeValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductStockValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductStoreValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductUrlValidator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryExtraParentNodeWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryExtraParentNodeWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryNodeWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryNodeWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryTreeWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryTreeWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryUrlWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryUrlWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category\CategoryWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Product\PriceProductStoreWriter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Product\PriceProductStoreWriterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Expander\ProductAttributeVisibilityExpander;
use SprykerFeature\Zed\ProductExperienceManagement\Business\Expander\ProductAttributeVisibilityExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat\PriceAmountFormatter;
use SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat\PriceAmountFormatterInterface;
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
 * @SuppressWarnings("PHPMD.ExcessiveClassLength")
 */
class ProductExperienceManagementBusinessFactory extends AbstractBusinessFactory
{
    use DataImportFactoryTrait;

    protected const string MODULE_NAME = 'ProductExperienceManagement';

    protected const string IMPORT_DIRECTORY = '/data/import/';

    protected const string CUSTOMER_ITEM_NUMBER_IMPORT_FILE_NAME = 'customer_item_number.csv';

    public function createExportPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return new ProductExportPlaceholderProvider(
            $this->getStoreFacade(),
            $this->getLocaleFacade(),
            $this->getPriceProductFacade(),
            $this->getStockFacade(),
        );
    }

    public function createProductExportDataProvider(): ProductExportDataProvider
    {
        return new ProductExportDataProvider();
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function createProductExportSteps(): array
    {
        return [
            $this->createProductCoreExportStep(),
            $this->createProductStoreExportStep(),
            $this->createProductCategoryExportStep(),
            $this->createProductMerchantExportStep(),
            $this->createProductLocalizedAttributesExportStep(),
            $this->createProductUrlExportStep(),
            $this->createProductPriceExportStep(),
            $this->createProductStockExportStep(),
            $this->createProductShipmentTypeExportStep(),
            $this->createProductImageExportStep(),
        ];
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function createSimpleProductExportSteps(): array
    {
        return [
            $this->createProductCoreExportStep(),
            $this->createProductStoreExportStep(),
            $this->createProductCategoryExportStep(),
            $this->createProductMerchantExportStep(),
            $this->createProductLocalizedAttributesExportStep(),
            $this->createProductUrlExportStep(),
            $this->createProductPriceExportStep(),
            $this->createProductStockExportStep(),
            $this->createProductShipmentTypeExportStep(),
            $this->createProductImageExportStep(),
            $this->createSimpleProductCollapseExportStep(),
        ];
    }

    public function createSimpleProductExportDataProvider(): ExportDataProviderInterface
    {
        return new SimpleProductExportDataProvider();
    }

    public function createSimpleProductCollapseExportStep(): ExportStepInterface
    {
        return new SimpleProductCollapseExportStep();
    }

    public function createProductCoreExportStep(): ExportStepInterface
    {
        return new ProductCoreExportStep();
    }

    public function createProductStoreExportStep(): ExportStepInterface
    {
        return new ProductStoreExportStep();
    }

    public function createProductCategoryExportStep(): ExportStepInterface
    {
        return new ProductCategoryExportStep();
    }

    public function createProductMerchantExportStep(): ExportStepInterface
    {
        return new ProductMerchantExportStep();
    }

    public function createProductLocalizedAttributesExportStep(): ExportStepInterface
    {
        return new ProductLocalizedAttributesExportStep($this->getUtilEncodingService());
    }

    public function createProductUrlExportStep(): ExportStepInterface
    {
        return new ProductUrlExportStep();
    }

    public function createProductPriceExportStep(): ExportStepInterface
    {
        return new ProductPriceExportStep(
            $this->createPriceAmountFormatter(),
            $this->getCurrencyFacade(),
        );
    }

    public function createProductStockExportStep(): ExportStepInterface
    {
        return new ProductStockExportStep();
    }

    public function createProductShipmentTypeExportStep(): ExportStepInterface
    {
        return new ProductShipmentTypeExportStep();
    }

    public function createProductImageExportStep(): ExportStepInterface
    {
        return new ProductImageExportStep();
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function createProductImportSteps(): array
    {
        return [
            $this->createProductPriceValidationStep(),
            $this->createProductValidationStep(),
            $this->createProductAbstractStep(),
            $this->createProductConcreteStep(),
            $this->createProductAbstractLocalizedAttributesStep(),
            $this->createProductConcreteLocalizedAttributesStep(),
            $this->createProductAbstractStoreStep(),
            $this->createProductUrlStep(),
            $this->createProductAbstractPriceStep(),
            $this->createProductConcretePriceStep(),
            $this->createProductAbstractPriceStoreStep(),
            $this->createProductConcretePriceStoreStep(),
            $this->createProductStockStep(),
            $this->createProductSearchStep(),
            $this->createProductAbstractImageStep(),
            $this->createProductConcreteImageStep(),
            $this->createProductShipmentTypeStep(),
            $this->createProductClassStep(),
            $this->createProductCategoryStep(),
            $this->createProductMerchantStep(),
        ];
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function createSimpleProductImportSteps(): array
    {
        return [
            $this->createSimpleProductValidationStep(),
            $this->createProductPriceValidationStep(),
            $this->createProductValidationStep(),
            $this->createProductAbstractStep(),
            $this->createProductConcreteStep(),
            $this->createProductAbstractLocalizedAttributesStep(),
            $this->createProductConcreteLocalizedAttributesStep(),
            $this->createProductAbstractStoreStep(),
            $this->createProductUrlStep(),
            $this->createProductAbstractPriceStep(),
            $this->createProductConcretePriceStep(),
            $this->createProductAbstractPriceStoreStep(),
            $this->createProductConcretePriceStoreStep(),
            $this->createProductStockStep(),
            $this->createProductSearchStep(),
            $this->createProductAbstractImageStep(),
            $this->createProductConcreteImageStep(),
            $this->createProductShipmentTypeStep(),
            $this->createProductClassStep(),
            $this->createProductCategoryStep(),
            $this->createProductMerchantStep(),
        ];
    }

    public function createSimpleProductValidationStep(): ImportStepInterface
    {
        return new SimpleProductValidationStep();
    }

    public function createProductAbstractStep(): ProductAbstractStep
    {
        return new ProductAbstractStep($this->getUtilEncodingService());
    }

    public function createProductValidationStep(): ImportStepInterface
    {
        return new ProductValidationStep(
            $this->getProductRowValidators(),
            $this->getProductBatchValidators(),
        );
    }

    /**
     * @return array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface>
     */
    public function getProductRowValidators(): array
    {
        return [
            $this->createProductCoreValidator(),
            $this->createProductStoreValidator(),
            $this->createProductStockValidator(),
            $this->createProductImageValidator(),
            $this->createProductShipmentTypeValidator(),
            $this->createProductClassValidator(),
            $this->createProductCategoryValidator(),
            $this->createProductMerchantValidator(),
        ];
    }

    /**
     * @return array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface>
     */
    public function getProductBatchValidators(): array
    {
        return [
            $this->createProductUrlValidator(),
            $this->createProductAbstractReferenceValidator(),
        ];
    }

    public function createProductCoreValidator(): ProductRowValidatorInterface
    {
        return new ProductCoreValidator($this->createProductRowReader(), $this->getProductApprovalFacade(), $this->getConfig());
    }

    public function createProductStoreValidator(): ProductRowValidatorInterface
    {
        return new ProductStoreValidator($this->createProductRowReader());
    }

    public function createProductUrlValidator(): ProductRowValidatorInterface
    {
        return new ProductUrlValidator($this->createProductRowReader());
    }

    public function createProductStockValidator(): ProductRowValidatorInterface
    {
        return new ProductStockValidator($this->createProductRowReader());
    }

    public function createProductImageValidator(): ProductRowValidatorInterface
    {
        return new ProductImageValidator($this->createProductRowReader());
    }

    public function createProductShipmentTypeValidator(): ProductRowValidatorInterface
    {
        return new ProductShipmentTypeValidator($this->createProductRowReader());
    }

    public function createProductClassValidator(): ProductRowValidatorInterface
    {
        return new ProductClassValidator($this->createProductRowReader());
    }

    public function createProductCategoryValidator(): ProductRowValidatorInterface
    {
        return new ProductCategoryValidator($this->createProductRowReader());
    }

    public function createProductMerchantValidator(): ProductRowValidatorInterface
    {
        return new ProductMerchantValidator($this->createProductRowReader());
    }

    public function createProductAbstractReferenceValidator(): ProductRowValidatorInterface
    {
        return new ProductAbstractReferenceValidator($this->createProductRowReader());
    }

    public function createProductRowReader(): ProductRowReaderInterface
    {
        return new ProductRowReader();
    }

    public function createProductConcreteStep(): ImportStepInterface
    {
        return new ProductConcreteStep($this->getConfig(), $this->getUtilEncodingService());
    }

    public function createProductAbstractLocalizedAttributesStep(): ImportStepInterface
    {
        return new ProductAbstractLocalizedAttributesStep($this->getUtilEncodingService());
    }

    public function createProductConcreteLocalizedAttributesStep(): ImportStepInterface
    {
        return new ProductConcreteLocalizedAttributesStep($this->getUtilEncodingService());
    }

    public function createProductAbstractStoreStep(): ImportStepInterface
    {
        return new ProductAbstractStoreStep($this->createProductRowReader());
    }

    public function createProductUrlStep(): ImportStepInterface
    {
        return new ProductUrlStep($this->getProductFacade(), $this->createProductRowReader());
    }

    public function createProductAbstractPriceStep(): ImportStepInterface
    {
        return new ProductAbstractPriceStep();
    }

    public function createProductConcretePriceStep(): ImportStepInterface
    {
        return new ProductConcretePriceStep();
    }

    public function createProductPriceValidationStep(): ImportStepInterface
    {
        return new ProductPriceValidationStep(
            $this->createPriceAmountFormatter(),
            $this->getStoreFacade(),
            $this->getCurrencyFacade(),
        );
    }

    public function createProductAbstractPriceStoreStep(): ImportStepInterface
    {
        return new ProductAbstractPriceStoreStep(
            $this->createPriceGroupReader(),
            $this->createPriceProductStoreWriter(),
        );
    }

    public function createProductConcretePriceStoreStep(): ImportStepInterface
    {
        return new ProductConcretePriceStoreStep(
            $this->createPriceGroupReader(),
            $this->createPriceProductStoreWriter(),
        );
    }

    public function createPriceGroupReader(): PriceGroupReaderInterface
    {
        return new PriceGroupReader();
    }

    public function createPriceProductStoreWriter(): PriceProductStoreWriterInterface
    {
        return new PriceProductStoreWriter(
            $this->createPriceAmountFormatter(),
            $this->getCurrencyFacade(),
        );
    }

    public function createPriceAmountFormatter(): PriceAmountFormatterInterface
    {
        return new PriceAmountFormatter($this->getConfig());
    }

    public function createProductStockStep(): ImportStepInterface
    {
        return new ProductStockStep($this->createProductAvailabilityUpdater(), $this->createProductRowReader());
    }

    public function createProductAvailabilityUpdater(): ProductAvailabilityUpdaterInterface
    {
        return new ProductAvailabilityUpdater($this->getStoreFacade(), $this->getStockFacade());
    }

    public function createProductSearchStep(): ImportStepInterface
    {
        return new ProductSearchStep();
    }

    public function createProductAbstractImageStep(): ImportStepInterface
    {
        return new ProductAbstractImageStep($this->createProductImageSetReader(), $this->createProductRowReader());
    }

    public function createProductConcreteImageStep(): ImportStepInterface
    {
        return new ProductConcreteImageStep($this->createProductImageSetReader(), $this->createProductRowReader());
    }

    public function createProductShipmentTypeStep(): ImportStepInterface
    {
        return new ProductShipmentTypeStep($this->createProductRowReader());
    }

    public function createProductClassStep(): ImportStepInterface
    {
        return new ProductClassStep($this->createProductRowReader());
    }

    public function createProductCategoryStep(): ImportStepInterface
    {
        return new ProductCategoryStep($this->createProductRowReader());
    }

    public function createProductMerchantStep(): ImportStepInterface
    {
        return new ProductMerchantStep();
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    public function createCategoryImportSteps(): array
    {
        return [
            $this->createCategoryValidationStep(),
            $this->createCategoryWriteStep(),
            $this->createCategoryImageStep(),
        ];
    }

    public function createCategoryValidationStep(): ImportStepInterface
    {
        return new CategoryValidationStep(
            $this->createCategoryReader(),
            $this->createCategoryValidationBatchReader(),
            $this->createCategoryParentValidator(),
            $this->createCategoryStoreValidator(),
            $this->createCategoryValueFormatValidator(),
            $this->createCategoryNameValidator(),
            $this->createCategoryValidationResultBuilder(),
            $this->createCategoryRowReader(),
            $this->createCategoryValidRowBuilder(),
        );
    }

    public function createCategoryValidationBatchReader(): CategoryValidationBatchReaderInterface
    {
        return new CategoryValidationBatchReader(
            $this->createCategoryReader(),
            $this->createCategoryTreeReader(),
            $this->createCategoryRowReader(),
        );
    }

    public function createCategoryValidRowBuilder(): CategoryValidRowBuilderInterface
    {
        return new CategoryValidRowBuilder(
            $this->createCategoryRowReader(),
            $this->createCategoryTreeResolver(),
            $this->createCategoryStoreResolver(),
        );
    }

    public function createCategoryWriteStep(): ImportStepInterface
    {
        return new CategoryWriteStep(
            $this->createCategoryReader(),
            $this->createCategoryRowReader(),
            $this->createCategoryWriter(),
        );
    }

    public function createCategoryImageStep(): ImportStepInterface
    {
        return new CategoryImageStep(
            $this->createCategoryReader(),
            $this->createCategoryRowReader(),
        );
    }

    public function createCategoryWriter(): CategoryWriterInterface
    {
        return new CategoryWriter(
            $this->createCategoryNodeWriter(),
            $this->createCategoryUrlValidator(),
            $this->createCategoryRowReader(),
            $this->createCategoryTreeResolver(),
            $this->createCategoryStoreResolver(),
            $this->createCategoryPublishEventExpander(),
        );
    }

    public function createCategoryNodeWriter(): CategoryNodeWriterInterface
    {
        return new CategoryNodeWriter(
            $this->createCategoryTreeWriter(),
            $this->createCategoryExtraParentNodeWriter(),
            $this->createCategoryTreeReader(),
            $this->createCategoryUrlWriter(),
            $this->createCategoryPublishEventExpander(),
        );
    }

    public function createCategoryTreeWriter(): CategoryTreeWriterInterface
    {
        return new CategoryTreeWriter($this->createCategoryTreeReader());
    }

    public function createCategoryExtraParentNodeWriter(): CategoryExtraParentNodeWriterInterface
    {
        return new CategoryExtraParentNodeWriter(
            $this->createCategoryTreeWriter(),
            $this->createCategoryTreeReader(),
            $this->createCategoryPublishEventExpander(),
        );
    }

    public function createCategoryPublishEventExpander(): CategoryPublishEventExpanderInterface
    {
        return new CategoryPublishEventExpander();
    }

    public function createCategoryUrlValidator(): CategoryUrlValidatorInterface
    {
        return new CategoryUrlValidator($this->createCategoryUrlPathBuilder(), $this->createCategoryTreeReader());
    }

    public function createCategoryUrlWriter(): CategoryUrlWriterInterface
    {
        return new CategoryUrlWriter($this->createCategoryUrlPathBuilder(), $this->createCategoryTreeReader(), $this->createCategoryPublishEventExpander());
    }

    public function createCategoryUrlPathBuilder(): CategoryUrlPathBuilderInterface
    {
        return new CategoryUrlPathBuilder($this->getConfig(), $this->createCategoryTreeReader());
    }

    public function createProductImageSetReader(): ProductImageSetReaderInterface
    {
        return new ProductImageSetReader();
    }

    public function createCategoryReader(): CategoryReaderInterface
    {
        return new CategoryReader();
    }

    public function createCategoryTreeReader(): CategoryTreeReaderInterface
    {
        return new CategoryTreeReader();
    }

    public function createCategoryParentValidator(): CategoryParentValidatorInterface
    {
        return new CategoryParentValidator($this->createCategoryRowReader(), $this->createCategoryTreeResolver(), $this->createCategoryValidationResultBuilder());
    }

    public function createCategoryStoreValidator(): CategoryStoreValidatorInterface
    {
        return new CategoryStoreValidator($this->createCategoryRowReader(), $this->createCategoryTreeResolver(), $this->createCategoryStoreResolver(), $this->createCategoryValidationResultBuilder());
    }

    public function createCategoryValueFormatValidator(): CategoryValueFormatValidatorInterface
    {
        return new CategoryValueFormatValidator($this->createCategoryRowReader(), $this->createCategoryValidationResultBuilder());
    }

    public function createCategoryNameValidator(): CategoryNameValidatorInterface
    {
        return new CategoryNameValidator($this->createCategoryRowReader(), $this->createCategoryTreeResolver(), $this->createCategoryValidationResultBuilder());
    }

    public function createCategoryValidationResultBuilder(): CategoryValidationResultBuilderInterface
    {
        return new CategoryValidationResultBuilder();
    }

    public function createCategoryRowReader(): CategoryRowReaderInterface
    {
        return new CategoryRowReader();
    }

    public function createCategoryTreeResolver(): CategoryTreeResolverInterface
    {
        return new CategoryTreeResolver($this->createCategoryRowReader());
    }

    public function createCategoryStoreResolver(): CategoryStoreResolverInterface
    {
        return new CategoryStoreResolver($this->createCategoryRowReader());
    }

    public function createCategoryPlaceholderProvider(): ColumnPlaceholderProviderInterface
    {
        return new CategoryPlaceholderProvider($this->getLocaleFacade());
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface>
     */
    public function createCategoryExportSteps(): array
    {
        return [
            $this->createCategoryCoreExportStep(),
            $this->createCategoryImageExportStep(),
        ];
    }

    public function createCategoryCoreExportStep(): ExportStepInterface
    {
        return new CategoryCoreExportStep($this->createCategoryReader());
    }

    public function createCategoryImageExportStep(): ExportStepInterface
    {
        return new CategoryImageExportStep();
    }

    public function createCategoryExportDataProvider(): ExportDataProviderInterface
    {
        return new CategoryExportDataProvider();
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
