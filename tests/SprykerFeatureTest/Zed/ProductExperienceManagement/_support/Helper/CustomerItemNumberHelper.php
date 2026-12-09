<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReaderConfigurationTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Orm\Zed\Company\Persistence\SpyCompany;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnit;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumber;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberSearch;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberSearchQuery;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberStorage;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberStorageQuery;
use Orm\Zed\Sales\Persistence\SpySalesOrderItemQuery;
use Spryker\Shared\Kernel\AbstractSharedConfig;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementConfig as ServiceProductExperienceManagementConfig;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementService;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceFactory;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\Testify\Helper\ConfigHelperTrait;
use SprykerTest\Shared\Testify\Helper\DataCleanupHelperTrait;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Zed\Testify\Helper\Business\BusinessHelperTrait;

class CustomerItemNumberHelper extends Module
{
    use BusinessHelperTrait;
    use ConfigHelperTrait;
    use DataCleanupHelperTrait;
    use DependencyHelperTrait;

    protected const string COMPANY_KEY_PREFIX = 'cin-company-';

    protected const string COMPANY_BUSINESS_UNIT_KEY_PREFIX = 'cin-business-unit-';

    protected const string COMPANY_STATUS_APPROVED = 'approved';

    protected const string OWNER_KEY_COMPANY_PATTERN = 'c%d';

    protected const string SEARCH_DATA_TIMESTAMP_KEY = '_timestamp';

    protected const string IMPORT_FILE_NAME_PATTERN = '%s/%s.csv';

    protected const string IMPORT_FILE_NAME_PREFIX = 'customer-item-number-import-';

    protected ?ProductExperienceManagementServiceInterface $mockedProductExperienceManagementService = null;

    public function mockCustomerItemNumberOwnerLevel(string $ownerLevel): void
    {
        $sharedConfig = $this->getConfigHelper()->mockSharedConfigMethod('getCustomerItemNumberOwnerLevel', $ownerLevel, 'ProductExperienceManagement');
        assert($sharedConfig instanceof AbstractSharedConfig);

        $serviceConfig = new ServiceProductExperienceManagementConfig();
        $serviceConfig->setSharedConfig($sharedConfig);

        $serviceFactory = new ProductExperienceManagementServiceFactory();
        $serviceFactory->setConfig($serviceConfig);

        $service = new ProductExperienceManagementService();
        $service->setFactory($serviceFactory);

        $this->getDependencyHelper()->setDependency(ProductExperienceManagementDependencyProvider::SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT, $service);
        $this->mockedProductExperienceManagementService = $service;
    }

    /**
     * Builds the owner key with the service of the mocked owner level. The locator's own service reads the unmocked
     * config, so an expectation built through it is always the company-level key.
     */
    public function buildCustomerItemNumberOwnerKey(CustomerItemNumberOwnerTransfer $customerItemNumberOwnerTransfer): ?string
    {
        if ($this->mockedProductExperienceManagementService === null) {
            $this->fail('Call mockCustomerItemNumberOwnerLevel() before building an expected owner key.');
        }

        return $this->mockedProductExperienceManagementService
            ->buildCustomerItemNumberOwner($customerItemNumberOwnerTransfer)
            ->getOwnerKey();
    }

    /**
     * Writes the row directly, without the facade validation, so tests can arrange rows of any owner level.
     *
     * @param array<string, mixed> $seed
     */
    public function haveCustomerItemNumber(array $seed): CustomerItemNumberTransfer
    {
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())->fromArray($seed, true);

        $customerItemNumberEntity = (new SpyCustomerItemNumber())
            ->setFkCompany($customerItemNumberTransfer->getIdCompanyOrFail())
            ->setFkCompanyBusinessUnit($customerItemNumberTransfer->getIdCompanyBusinessUnit())
            ->setFkCustomer($customerItemNumberTransfer->getIdCustomer())
            ->setFkProduct($customerItemNumberTransfer->getIdProductConcreteOrFail())
            ->setOwnerKey($customerItemNumberTransfer->getOwnerKeyOrFail())
            ->setItemNumber($customerItemNumberTransfer->getItemNumberOrFail());

        if ($customerItemNumberTransfer->getIsActive() !== null) {
            $customerItemNumberEntity->setIsActive($customerItemNumberTransfer->getIsActive());
        }

        if ($customerItemNumberTransfer->getSource() !== null) {
            $customerItemNumberEntity->setSource($customerItemNumberTransfer->getSource());
        }

        $customerItemNumberEntity->setUpdatedBy($customerItemNumberTransfer->getUpdatedBy());

        $customerItemNumberEntity->save();
        $idCustomerItemNumber = $customerItemNumberEntity->getIdCustomerItemNumber();
        $ownerKey = $customerItemNumberEntity->getOwnerKey();

        // The search and storage rows have no foreign key, so the cascade delete of the company does not remove them.
        $this->getDataCleanupHelper()->_addCleanup(function () use ($idCustomerItemNumber, $ownerKey): void {
            SpyCustomerItemNumberSearchQuery::create()->filterByFkCustomerItemNumber($idCustomerItemNumber)->delete();
            SpyCustomerItemNumberStorageQuery::create()->filterByOwnerKey($ownerKey)->delete();
        });

        return $customerItemNumberTransfer->setIdCustomerItemNumber($idCustomerItemNumber);
    }

    /**
     * Writes the row with the owner key the configured owner level produces, so a caller that knows only the
     * owner ids - a dynamic fixture of a Cypress spec - does not have to build that key itself.
     *
     * @param array<string, mixed> $seed
     */
    public function haveCustomerItemNumberWithResolvedOwner(array $seed): CustomerItemNumberTransfer
    {
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())->fromArray($seed, true);

        $customerItemNumberOwnerTransfer = $this->createProductExperienceManagementService()->buildCustomerItemNumberOwner(
            (new CustomerItemNumberOwnerTransfer())
                ->setIdCompany($customerItemNumberTransfer->getIdCompany())
                ->setIdCompanyBusinessUnit($customerItemNumberTransfer->getIdCompanyBusinessUnit())
                ->setIdCustomer($customerItemNumberTransfer->getIdCustomer()),
        );

        return $this->haveCustomerItemNumber(
            [CustomerItemNumberTransfer::OWNER_KEY => $customerItemNumberOwnerTransfer->getOwnerKeyOrFail()] + $seed,
        );
    }

    protected function createProductExperienceManagementService(): ProductExperienceManagementServiceInterface
    {
        $productExperienceManagementService = new ProductExperienceManagementService();
        $productExperienceManagementService->setFactory(new ProductExperienceManagementServiceFactory());

        return $productExperienceManagementService;
    }

    public function findCustomerItemNumberEntity(int $idCustomerItemNumber): ?SpyCustomerItemNumber
    {
        return SpyCustomerItemNumberQuery::create()
            ->filterByIdCustomerItemNumber($idCustomerItemNumber)
            ->findOne();
    }

    public function getCustomerItemNumberEntity(int $idCustomerItemNumber): SpyCustomerItemNumber
    {
        return SpyCustomerItemNumberQuery::create()
            ->filterByIdCustomerItemNumber($idCustomerItemNumber)
            ->requireOne();
    }

    /**
     * @return list<int>
     */
    public function getCustomerItemNumberIdsByOwnerKey(string $ownerKey): array
    {
        /** @var \Propel\Runtime\Collection\ArrayCollection<int> $customerItemNumberIds */
        $customerItemNumberIds = SpyCustomerItemNumberQuery::create()
            ->filterByOwnerKey($ownerKey)
            ->orderByIdCustomerItemNumber()
            ->select(['id_customer_item_number'])
            ->find();

        return array_map('intval', $customerItemNumberIds->getData());
    }

    public function countCustomerItemNumberEntitiesByOwnerKey(string $ownerKey): int
    {
        return SpyCustomerItemNumberQuery::create()
            ->filterByOwnerKey($ownerKey)
            ->count();
    }

    /**
     * Writes the company directly with a unique key and removes it after the test; the delete cascades to its mappings.
     */
    public function haveCompanyWithKey(?string $name = null): CompanyTransfer
    {
        $companyKey = uniqid(static::COMPANY_KEY_PREFIX, true);
        $companyEntity = (new SpyCompany())
            ->setName($name ?? $companyKey)
            ->setKey($companyKey)
            ->setStatus(static::COMPANY_STATUS_APPROVED)
            ->setIsActive(true);
        $companyEntity->save();

        $this->getDataCleanupHelper()->_addCleanup(function () use ($companyEntity): void {
            SpyCompanyQuery::create()->filterByIdCompany($companyEntity->getIdCompany())->delete();
        });

        return (new CompanyTransfer())->fromArray($companyEntity->toArray(), true);
    }

    public function haveCompanyBusinessUnitWithKey(CompanyTransfer $companyTransfer): CompanyBusinessUnitTransfer
    {
        $companyBusinessUnitKey = uniqid(static::COMPANY_BUSINESS_UNIT_KEY_PREFIX, true);
        $companyBusinessUnitEntity = (new SpyCompanyBusinessUnit())
            ->setFkCompany($companyTransfer->getIdCompanyOrFail())
            ->setName($companyBusinessUnitKey)
            ->setKey($companyBusinessUnitKey);
        $companyBusinessUnitEntity->save();

        $this->getDataCleanupHelper()->_addCleanup(function () use ($companyBusinessUnitEntity): void {
            SpyCompanyBusinessUnitQuery::create()->filterByIdCompanyBusinessUnit($companyBusinessUnitEntity->getIdCompanyBusinessUnit())->delete();
        });

        return (new CompanyBusinessUnitTransfer())->fromArray($companyBusinessUnitEntity->toArray(), true);
    }

    /**
     * @param list<string> $header
     * @param list<list<string>> $rows
     */
    public function haveCustomerItemNumberImportConfiguration(string $importType, array $header, array $rows): DataImporterConfigurationTransfer
    {
        $filePath = sprintf(static::IMPORT_FILE_NAME_PATTERN, sys_get_temp_dir(), uniqid(static::IMPORT_FILE_NAME_PREFIX, true));
        $fileHandle = fopen($filePath, 'w');
        assert($fileHandle !== false);

        foreach ([$header, ...$rows] as $row) {
            fputcsv($fileHandle, $row, ',', '"', '\\');
        }

        fclose($fileHandle);

        $this->getDataCleanupHelper()->_addCleanup(function () use ($filePath): void {
            unlink($filePath);
        });

        return (new DataImporterConfigurationTransfer())
            ->setImportType($importType)
            ->setReaderConfiguration((new DataImporterReaderConfigurationTransfer())->setFileName($filePath));
    }

    /**
     * @return array<int, string>
     */
    public function getItemNumbersIndexedByIdProductConcrete(string $ownerKey): array
    {
        $itemNumbers = [];

        foreach (SpyCustomerItemNumberQuery::create()->filterByOwnerKey($ownerKey)->find() as $customerItemNumberEntity) {
            $itemNumbers[$customerItemNumberEntity->getFkProduct()] = $customerItemNumberEntity->getItemNumber();
        }

        ksort($itemNumbers);

        return $itemNumbers;
    }

    /**
     * @return array<int, string>
     */
    public function getActiveItemNumbersIndexedByIdProductConcrete(string $ownerKey): array
    {
        $itemNumbers = [];

        foreach (SpyCustomerItemNumberQuery::create()->filterByOwnerKey($ownerKey)->filterByIsActive(true)->find() as $customerItemNumberEntity) {
            $itemNumbers[$customerItemNumberEntity->getFkProduct()] = $customerItemNumberEntity->getItemNumber();
        }

        ksort($itemNumbers);

        return $itemNumbers;
    }

    /**
     * Returns the business factory with the mocked config and dependencies of the test, for plugins that resolve their own factory.
     */
    public function getProductExperienceManagementBusinessFactory(): ProductExperienceManagementBusinessFactory
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $productExperienceManagementBusinessFactory */
        $productExperienceManagementBusinessFactory = $this->getBusinessHelper()->getFactory('ProductExperienceManagement');

        return $productExperienceManagementBusinessFactory;
    }

    public function haveCustomerItemNumberOfNewCompany(string $itemNumber, ?int $idProductConcrete = null): CustomerItemNumberTransfer
    {
        $companyTransfer = $this->haveCompanyWithKey();

        return $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(static::OWNER_KEY_COMPANY_PATTERN, $companyTransfer->getIdCompanyOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $idProductConcrete ?? $this->getProductDataHelper()->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    /**
     * Creates one more mapping of the owner of the given mapping, for a new product concrete.
     */
    public function haveCustomerItemNumberOfOwner(CustomerItemNumberTransfer $ownerCustomerItemNumberTransfer, string $itemNumber): CustomerItemNumberTransfer
    {
        return $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $ownerCustomerItemNumberTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $ownerCustomerItemNumberTransfer->getIdCompanyBusinessUnit(),
            CustomerItemNumberTransfer::ID_CUSTOMER => $ownerCustomerItemNumberTransfer->getIdCustomer(),
            CustomerItemNumberTransfer::OWNER_KEY => $ownerCustomerItemNumberTransfer->getOwnerKeyOrFail(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->getProductDataHelper()->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    public function getProductConcreteOfCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): ProductConcreteTransfer
    {
        $productEntity = SpyProductQuery::create()
            ->filterByIdProduct($customerItemNumberTransfer->getIdProductConcreteOrFail())
            ->requireOne();

        return (new ProductConcreteTransfer())
            ->setIdProductConcrete($productEntity->getIdProduct())
            ->setFkProductAbstract($productEntity->getFkProductAbstract())
            ->setSku($productEntity->getSku());
    }

    /**
     * @return array<int, string|null> Keys are sales order item ids, in ascending order.
     */
    public function getCustomerItemNumbersIndexedByIdSalesOrderItem(int $idSalesOrder): array
    {
        $customerItemNumbers = [];

        $salesOrderItemEntities = SpySalesOrderItemQuery::create()
            ->filterByFkSalesOrder($idSalesOrder)
            ->orderByIdSalesOrderItem()
            ->find();

        foreach ($salesOrderItemEntities as $salesOrderItemEntity) {
            $customerItemNumbers[$salesOrderItemEntity->getIdSalesOrderItem()] = $salesOrderItemEntity->getCustomerItemNumber();
        }

        return $customerItemNumbers;
    }

    public function findCustomerItemNumberSearchEntity(int $idCustomerItemNumber): ?SpyCustomerItemNumberSearch
    {
        return SpyCustomerItemNumberSearchQuery::create()
            ->filterByFkCustomerItemNumber($idCustomerItemNumber)
            ->findOne();
    }

    public function countCustomerItemNumberSearchEntitiesByKey(string $key): int
    {
        return SpyCustomerItemNumberSearchQuery::create()
            ->filterByKey($key)
            ->count();
    }

    public function deleteCustomerItemNumberSearchEntities(int $idCustomerItemNumber): void
    {
        SpyCustomerItemNumberSearchQuery::create()
            ->filterByFkCustomerItemNumber($idCustomerItemNumber)
            ->delete();
    }

    public function findCustomerItemNumberStorageEntity(string $ownerKey): ?SpyCustomerItemNumberStorage
    {
        return SpyCustomerItemNumberStorageQuery::create()
            ->filterByOwnerKey($ownerKey)
            ->findOne();
    }

    /**
     * Returns the search document without the `_timestamp` that the synchronization behavior adds.
     *
     * @param array<string, mixed>|string $data
     *
     * @return array<string, mixed>
     */
    public function getDocumentData(array|string|null $data): array
    {
        $documentData = is_string($data) ? json_decode($data, true, 512, JSON_THROW_ON_ERROR) : ($data ?? []);
        unset($documentData[static::SEARCH_DATA_TIMESTAMP_KEY]);

        return $documentData;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }
}
