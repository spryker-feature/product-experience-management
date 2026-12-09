<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\DataImport;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use ReflectionProperty;
use Spryker\Zed\DataImport\Business\Model\Publisher\DataImporterPublisher;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataImport\CustomerItemNumberDataImportPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * The importer commits each row in its own database transaction, so these tests run without the test transaction
 * and remove their fixtures (companies cascade to their mappings) after each test.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Plugin
 * @group DataImport
 * @group CustomerItemNumberDataImportPluginTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberDataImportPluginTest extends Unit
{
    protected const string IMPORT_TYPE = 'customer-item-number';

    /**
     * @var list<string>
     */
    protected const array HEADER = ['owner', 'concrete_sku', 'customer_item_number'];

    /**
     * @var list<string>
     */
    protected const array HEADER_WITH_COMPANY_KEY = ['owner', 'company_key', 'concrete_sku', 'customer_item_number'];

    protected ProductExperienceManagementCommunicationTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected ProductConcreteTransfer $productConcreteTransfer;

    protected ProductConcreteTransfer $secondProductConcreteTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $this->companyTransfer = $this->tester->haveCompanyWithKey();
        $this->productConcreteTransfer = $this->tester->haveProduct();
        $this->secondProductConcreteTransfer = $this->tester->haveProduct();
    }

    /**
     * @disableTransaction
     */
    public function testImportCreatesTheMappingsOfTheCompany(): void
    {
        // Arrange
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), ' ACME-1 '],
            [$this->companyTransfer->getKeyOrFail(), $this->secondProductConcreteTransfer->getSkuOrFail(), 'ACME-2'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertTrue($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(2, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertSame(
            [
                $this->productConcreteTransfer->getIdProductConcreteOrFail() => 'ACME-1',
                $this->secondProductConcreteTransfer->getIdProductConcreteOrFail() => 'ACME-2',
            ],
            $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getCompanyOwnerKey()),
        );

        foreach ($this->tester->getCustomerItemNumberIdsByOwnerKey($this->getCompanyOwnerKey()) as $idCustomerItemNumber) {
            $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($idCustomerItemNumber);
            $this->assertTrue($customerItemNumberEntity->getIsActive());
            $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT, $customerItemNumberEntity->getSource());
            $this->assertSame('', (string)$customerItemNumberEntity->getUpdatedBy());
        }
    }

    /**
     * The import turns entity events off, so the step registers a publish event for each saved mapping (AC1 of the publish story).
     *
     * @disableTransaction
     */
    public function testImportRegistersPublishEventsForTheSavedMappings(): void
    {
        // Arrange
        $this->resetImportedEntityEvents();
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'ACME-1'],
            ['unknown-company-key', $this->secondProductConcreteTransfer->getSkuOrFail(), 'ACME-2'],
        ]);

        // Act
        $this->import($dataImporterConfigurationTransfer);

        // Assert
        $importedEntityEvents = $this->getImportedEntityEvents();
        $this->resetImportedEntityEvents();
        $idCustomerItemNumber = $this->tester->getCustomerItemNumberIdsByOwnerKey($this->getCompanyOwnerKey())[0];
        $this->assertSame(
            [$idCustomerItemNumber],
            array_keys($importedEntityEvents[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH] ?? []),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportReplacesTheNumberOfAnExistingMappingAndKeepsMappingsThatAreNotInTheFile(): void
    {
        // Arrange
        $this->haveCompanyCustomerItemNumber($this->productConcreteTransfer, 'OLD-1');
        $this->haveCompanyCustomerItemNumber($this->secondProductConcreteTransfer, 'KEPT-2');
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'NEW-1'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertTrue($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(
            [
                $this->productConcreteTransfer->getIdProductConcreteOrFail() => 'NEW-1',
                $this->secondProductConcreteTransfer->getIdProductConcreteOrFail() => 'KEPT-2',
            ],
            $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getCompanyOwnerKey()),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportReactivatesAnInactiveRowAndResetsSourceAndUpdatedBy(): void
    {
        // Arrange
        $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $this->getCompanyOwnerKey(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => 'OLD-1',
            CustomerItemNumberTransfer::IS_ACTIVE => false,
            CustomerItemNumberTransfer::SOURCE => ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
            CustomerItemNumberTransfer::UPDATED_BY => 'Jane Doe',
        ]);
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'NEW-1'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertTrue($dataImporterReportTransfer->getIsSuccess(), $this->getReportMessages($dataImporterReportTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($this->tester->getCustomerItemNumberIdsByOwnerKey($this->getCompanyOwnerKey())[0]);
        $this->assertSame('NEW-1', $customerItemNumberEntity->getItemNumber());
        $this->assertTrue($customerItemNumberEntity->getIsActive());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT, $customerItemNumberEntity->getSource());
        $this->assertSame('', (string)$customerItemNumberEntity->getUpdatedBy());
    }

    /**
     * @disableTransaction
     */
    public function testImportFailsOnlyTheRowsWithAnUnknownOwnerAnUnknownSkuOrADuplicateNumber(): void
    {
        // Arrange
        $this->haveCompanyCustomerItemNumber($this->productConcreteTransfer, 'TAKEN-1');
        $thirdProductConcreteTransfer = $this->tester->haveProduct();
        $fourthProductConcreteTransfer = $this->tester->haveProduct();
        $companyKey = $this->companyTransfer->getKeyOrFail();
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            ['unknown-company-key-customer-item-number', $this->secondProductConcreteTransfer->getSkuOrFail(), 'X-1'],
            [$companyKey, 'unknown-sku-customer-item-number', 'X-2'],
            [$companyKey, $this->secondProductConcreteTransfer->getSkuOrFail(), 'taken-1'],
            [$companyKey, $thirdProductConcreteTransfer->getSkuOrFail(), 'IN-FILE-1'],
            [$companyKey, $fourthProductConcreteTransfer->getSkuOrFail(), 'in-file-1'],
            [$companyKey, $this->secondProductConcreteTransfer->getSkuOrFail(), 'VALID-2'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(2, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertCount(4, $dataImporterReportTransfer->getMessages());
        $this->assertSame(
            [
                $this->productConcreteTransfer->getIdProductConcreteOrFail() => 'TAKEN-1',
                $this->secondProductConcreteTransfer->getIdProductConcreteOrFail() => 'VALID-2',
                $thirdProductConcreteTransfer->getIdProductConcreteOrFail() => 'IN-FILE-1',
            ],
            $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getCompanyOwnerKey()),
        );
        $this->assertStringContainsString('This item number is already used for another product.', $this->getReportMessages($dataImporterReportTransfer));
    }

    /**
     * @disableTransaction
     */
    public function testImportFailsTheRowsAboveTheLimitPerOwner(): void
    {
        // Arrange
        $this->tester->mockConfigMethod('getCustomerItemNumberLimitPerOwner', 1);
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'ACME-1'],
            [$this->companyTransfer->getKeyOrFail(), $this->secondProductConcreteTransfer->getSkuOrFail(), 'ACME-2'],
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'ACME-1-NEW'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(2, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertStringContainsString('You can save max. 1 item numbers.', $this->getReportMessages($dataImporterReportTransfer));
        $this->assertSame(
            [$this->productConcreteTransfer->getIdProductConcreteOrFail() => 'ACME-1-NEW'],
            $this->tester->getItemNumbersIndexedByIdProductConcrete($this->getCompanyOwnerKey()),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportReadsTheBusinessUnitKeyAtCompanyBusinessUnitLevel(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT);
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey($this->companyTransfer);
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$companyBusinessUnitTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'BU-1'],
            [$this->companyTransfer->getKeyOrFail(), $this->secondProductConcreteTransfer->getSkuOrFail(), 'BU-2'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertSame(1, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertStringContainsString('Company business unit with key', $this->getReportMessages($dataImporterReportTransfer));
        $this->assertSame(
            [$this->productConcreteTransfer->getIdProductConcreteOrFail() => 'BU-1'],
            $this->tester->getItemNumbersIndexedByIdProductConcrete(sprintf('bu%d', $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail())),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportReadsTheCustomerReferenceAndTheCompanyKeyAtCustomerLevel(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER);
        $customerTransfer = $this->tester->haveCustomerWithCompanyUser($this->companyTransfer);
        $customerWithoutCompanyUserTransfer = $this->tester->haveCustomerWithoutCompanyUser();
        $dataImporterConfigurationTransfer = $this->tester->haveCustomerItemNumberImportConfiguration(static::IMPORT_TYPE, static::HEADER_WITH_COMPANY_KEY, [
            [$customerTransfer->getCustomerReferenceOrFail(), $this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'CU-1'],
            [$customerTransfer->getCustomerReferenceOrFail(), 'unknown-company-key-customer-item-number', $this->secondProductConcreteTransfer->getSkuOrFail(), 'CU-2'],
            [$customerWithoutCompanyUserTransfer->getCustomerReferenceOrFail(), $this->companyTransfer->getKeyOrFail(), $this->secondProductConcreteTransfer->getSkuOrFail(), 'CU-3'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertSame(1, $dataImporterReportTransfer->getImportedDataSetCount());
        $reportMessages = $this->getReportMessages($dataImporterReportTransfer);
        $this->assertStringContainsString('Company with key "unknown-company-key-customer-item-number" not found.', $reportMessages);
        $this->assertStringContainsString('Owner not found.', $reportMessages);
        $this->assertSame(
            [$this->productConcreteTransfer->getIdProductConcreteOrFail() => 'CU-1'],
            $this->tester->getItemNumbersIndexedByIdProductConcrete(
                sprintf('c%d-cu%d', $this->companyTransfer->getIdCompanyOrFail(), $customerTransfer->getIdCustomerOrFail()),
            ),
        );
    }

    /**
     * @disableTransaction
     */
    public function testImportFailsEveryRowForAnUnsupportedOwnerLevel(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel('unknown_level');
        $dataImporterConfigurationTransfer = $this->haveImportConfiguration([
            [$this->companyTransfer->getKeyOrFail(), $this->productConcreteTransfer->getSkuOrFail(), 'ACME-1'],
        ]);

        // Act
        $dataImporterReportTransfer = $this->import($dataImporterConfigurationTransfer);

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(0, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertStringContainsString('owner level "unknown_level" is not supported', $this->getReportMessages($dataImporterReportTransfer));
    }

    public function testGetImportTypeReturnsTheCustomerItemNumberImportType(): void
    {
        // Act
        $importType = (new CustomerItemNumberDataImportPlugin())->getImportType();

        // Assert
        $this->assertSame(static::IMPORT_TYPE, $importType);
    }

    /**
     * @param list<list<string>> $rows
     */
    protected function haveImportConfiguration(array $rows): DataImporterConfigurationTransfer
    {
        return $this->tester->haveCustomerItemNumberImportConfiguration(static::IMPORT_TYPE, static::HEADER, $rows);
    }

    protected function import(DataImporterConfigurationTransfer $dataImporterConfigurationTransfer): DataImporterReportTransfer
    {
        return (new CustomerItemNumberDataImportPlugin())
            ->setBusinessFactory($this->tester->getProductExperienceManagementBusinessFactory())
            ->import($dataImporterConfigurationTransfer);
    }

    protected function haveCompanyCustomerItemNumber(ProductConcreteTransfer $productConcreteTransfer, string $itemNumber): void
    {
        $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $this->getCompanyOwnerKey(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    protected function getReportMessages(DataImporterReportTransfer $dataImporterReportTransfer): string
    {
        $messages = [];

        foreach ($dataImporterReportTransfer->getMessages() as $dataImporterReportMessageTransfer) {
            $messages[] = (string)$dataImporterReportMessageTransfer->getMessage();
        }

        return implode(PHP_EOL, $messages);
    }

    protected function getCompanyOwnerKey(): string
    {
        return sprintf('c%d', $this->companyTransfer->getIdCompanyOrFail());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function getImportedEntityEvents(): array
    {
        return (new ReflectionProperty(DataImporterPublisher::class, 'importedEntityEvents'))->getValue();
    }

    protected function resetImportedEntityEvents(): void
    {
        (new ReflectionProperty(DataImporterPublisher::class, 'importedEntityEvents'))->setValue(null, []);
    }
}
