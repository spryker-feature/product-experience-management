<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\Facade\CustomerItemNumber;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\PaginationTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\SortTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Facade
 * @group CustomerItemNumber
 * @group GetCustomerItemNumberCollectionTest
 * Add your own group annotations below this line
 */
class GetCustomerItemNumberCollectionTest extends Unit
{
    protected ProductExperienceManagementBusinessTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected ProductConcreteTransfer $productConcreteTransfer;

    protected ProductConcreteTransfer $secondProductConcreteTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $this->companyTransfer = $this->tester->haveCompany();
        $this->productConcreteTransfer = $this->tester->haveProduct();
        $this->secondProductConcreteTransfer = $this->tester->haveProduct();
    }

    public function testGetCustomerItemNumberCollectionFiltersByOwnerKeyAndExpandsTheSku(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'ACME-1');
        $this->haveCompanyCustomerItemNumber($this->tester->haveCompany(), $this->productConcreteTransfer, 'ACME-1');

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addOwnerKey($customerItemNumberTransfer->getOwnerKeyOrFail())),
        );

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $resultCustomerItemNumberTransfer = $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0);
        $this->assertSame($customerItemNumberTransfer->getIdCustomerItemNumberOrFail(), $resultCustomerItemNumberTransfer->getIdCustomerItemNumber());
        $this->assertSame($this->productConcreteTransfer->getSkuOrFail(), $resultCustomerItemNumberTransfer->getSku());
        $this->assertSame($this->productConcreteTransfer->getIdProductConcreteOrFail(), $resultCustomerItemNumberTransfer->getIdProductConcrete());
        $this->assertSame($this->companyTransfer->getIdCompanyOrFail(), $resultCustomerItemNumberTransfer->getIdCompany());
        $this->assertSame('ACME-1', $resultCustomerItemNumberTransfer->getItemNumber());
        $this->assertNotNull($resultCustomerItemNumberTransfer->getCreatedAt());
    }

    public function testGetCustomerItemNumberCollectionReturnsTheUuid(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'UUID-1');

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addIdCompany($this->companyTransfer->getIdCompanyOrFail())),
        );

        // Assert
        $resultCustomerItemNumberTransfer = $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0);
        $this->assertNotEmpty($resultCustomerItemNumberTransfer->getUuid());
        $this->assertSame(
            $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())->getUuid(),
            $resultCustomerItemNumberTransfer->getUuid(),
        );
    }

    public function testGetCustomerItemNumberCollectionFiltersByCompanyProductSkuAndItemNumberCaseInsensitively(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'ACME-1');
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->secondProductConcreteTransfer, 'ACME-2');
        $customerItemNumberConditionsTransfer = (new CustomerItemNumberConditionsTransfer())
            ->addIdCompany($this->companyTransfer->getIdCompanyOrFail())
            ->addIdProductConcrete($this->productConcreteTransfer->getIdProductConcreteOrFail())
            ->addSku($this->productConcreteTransfer->getSkuOrFail())
            ->addItemNumber(' acme-1 ');

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection($this->createCriteria($customerItemNumberConditionsTransfer));

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame(
            $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getIdCustomerItemNumber(),
        );
    }

    public function testGetCustomerItemNumberCollectionSortsAndPaginates(): void
    {
        // Arrange
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'B-1');
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->secondProductConcreteTransfer, 'C-1');
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct(), 'A-1');
        $customerItemNumberCriteriaTransfer = $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addIdCompany($this->companyTransfer->getIdCompanyOrFail()))
            ->addSort((new SortTransfer())->setField('unknownField')->setIsAscending(true))
            ->addSort((new SortTransfer())->setField(CustomerItemNumberTransfer::ITEM_NUMBER)->setIsAscending(false))
            ->setPagination((new PaginationTransfer())->setPage(2)->setMaxPerPage(2));

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame('A-1', $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
        $this->assertSame(3, $customerItemNumberCollectionTransfer->getPaginationOrFail()->getNbResults());
    }

    public function testGetCustomerItemNumberCollectionReturnsPagesWithoutOverlapWhenNoSortIsGiven(): void
    {
        // Arrange
        $customerItemNumberIds = [
            $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'B-1')->getIdCustomerItemNumberOrFail(),
            $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->secondProductConcreteTransfer, 'A-1')->getIdCustomerItemNumberOrFail(),
            $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct(), 'C-1')->getIdCustomerItemNumberOrFail(),
        ];
        $pagedCustomerItemNumberIds = [];

        // Act
        foreach ([0, 1, 2] as $offset) {
            $customerItemNumberCriteriaTransfer = $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addIdCompany($this->companyTransfer->getIdCompanyOrFail()))
                ->setPagination((new PaginationTransfer())->setLimit(1)->setOffset($offset));

            foreach ($this->tester->getFacade()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer)->getCustomerItemNumbers() as $customerItemNumberTransfer) {
                $pagedCustomerItemNumberIds[] = $customerItemNumberTransfer->getIdCustomerItemNumberOrFail();
            }
        }

        // Assert
        $this->assertSame($customerItemNumberIds, $pagedCustomerItemNumberIds);
    }

    public function testGetCustomerItemNumberCollectionPaginatesWithLimitAndOffset(): void
    {
        // Arrange
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'B-1');
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->secondProductConcreteTransfer, 'A-1');
        $customerItemNumberCriteriaTransfer = $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addIdCompany($this->companyTransfer->getIdCompanyOrFail()))
            ->addSort((new SortTransfer())->setField(CustomerItemNumberTransfer::ITEM_NUMBER)->setIsAscending(true))
            ->setPagination((new PaginationTransfer())->setLimit(1)->setOffset(1));

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame('B-1', $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
        $this->assertSame(2, $customerItemNumberCollectionTransfer->getPaginationOrFail()->getNbResults());
    }

    /**
     * @dataProvider getOwnerLevelsDataProvider
     */
    public function testGetCustomerItemNumberCollectionReturnsOnlyMappingsOfTheConfiguredLevel(string $ownerLevel, string $expectedItemNumber): void
    {
        // Arrange
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer);
        $customerTransfer = $this->tester->haveCustomerWithCompanyUser($this->companyTransfer);
        $idCompany = $this->companyTransfer->getIdCompanyOrFail();
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'COMPANY-1');
        $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('bu%d', $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => 'BUSINESS-UNIT-1',
        ]);
        $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
            CustomerItemNumberTransfer::ID_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d-cu%d', $idCompany, $customerTransfer->getIdCustomerOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => 'CUSTOMER-1',
        ]);
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addIdCompany($idCompany)),
        );

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
        $this->assertSame($expectedItemNumber, $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->offsetGet(0)->getItemNumber());
    }

    /**
     * @return array<string, list<string>>
     */
    protected function getOwnerLevelsDataProvider(): array
    {
        return [
            'company' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY, 'COMPANY-1'],
            'company business unit' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT, 'BUSINESS-UNIT-1'],
            'customer' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER, 'CUSTOMER-1'],
        ];
    }

    public function testGetCustomerItemNumberCollectionReturnsAnEmptyCollectionForAnUnknownLevel(): void
    {
        // Arrange
        $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'ACME-1');
        $this->tester->mockCustomerItemNumberOwnerLevel('unknown_level');

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addIdCompany($this->companyTransfer->getIdCompanyOrFail())),
        );

        // Assert
        $this->assertCount(0, $customerItemNumberCollectionTransfer->getCustomerItemNumbers());
    }

    /**
     * @dataProvider getSupportedOwnerLevelsDataProvider
     */
    public function testGetCustomerItemNumberCollectionFiltersByStatusSourceAndOwnerIds(string $ownerLevel): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $ownerSeed = $this->createOwnerSeed($ownerLevel);
        $activeImportTransfer = $this->haveOwnerCustomerItemNumber($ownerSeed, 'A-1');
        $inactiveStorefrontTransfer = $this->haveOwnerCustomerItemNumber($ownerSeed, 'B-1', false, ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT);
        $ownerKey = $activeImportTransfer->getOwnerKeyOrFail();

        // Act
        $activeIds = $this->getIds((new CustomerItemNumberConditionsTransfer())->addOwnerKey($ownerKey)->setIsActive(true));
        $inactiveIds = $this->getIds((new CustomerItemNumberConditionsTransfer())->addOwnerKey($ownerKey)->setIsActive(false));
        $allIds = $this->getIds((new CustomerItemNumberConditionsTransfer())->addOwnerKey($ownerKey));
        $storefrontIds = $this->getIds((new CustomerItemNumberConditionsTransfer())->addOwnerKey($ownerKey)->addSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT));
        $companyIds = $this->getIds((new CustomerItemNumberConditionsTransfer())->addOwnerKey($ownerKey)->addIdCompany($this->companyTransfer->getIdCompanyOrFail()));

        // Assert
        $this->assertSame([$activeImportTransfer->getIdCustomerItemNumberOrFail()], $activeIds);
        $this->assertSame([$inactiveStorefrontTransfer->getIdCustomerItemNumberOrFail()], $inactiveIds);
        $this->assertSame([$activeImportTransfer->getIdCustomerItemNumberOrFail(), $inactiveStorefrontTransfer->getIdCustomerItemNumberOrFail()], $allIds);
        $this->assertSame([$inactiveStorefrontTransfer->getIdCustomerItemNumberOrFail()], $storefrontIds);
        $this->assertSame($allIds, $companyIds);
    }

    public function testGetCustomerItemNumberCollectionFiltersByBusinessUnitIds(): void
    {
        // Arrange
        $ownerLevel = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $ownerSeed = $this->createOwnerSeed($ownerLevel);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerSeed, 'BU-1');
        $idCompanyBusinessUnit = $ownerSeed[CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT];

        // Act
        $idsOfBusinessUnit = $this->getIds((new CustomerItemNumberConditionsTransfer())->addIdCompanyBusinessUnit($idCompanyBusinessUnit));
        $idsOfOtherBusinessUnit = $this->getIds((new CustomerItemNumberConditionsTransfer())->addIdCompanyBusinessUnit($idCompanyBusinessUnit + 1000000));

        // Assert
        $this->assertSame([$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()], $idsOfBusinessUnit);
        $this->assertSame([], $idsOfOtherBusinessUnit);
    }

    public function testGetCustomerItemNumberCollectionFiltersByCustomerIds(): void
    {
        // Arrange
        $ownerLevel = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER;
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $ownerSeed = $this->createOwnerSeed($ownerLevel);
        $customerItemNumberTransfer = $this->haveOwnerCustomerItemNumber($ownerSeed, 'CU-1');
        $idCustomer = $ownerSeed[CustomerItemNumberTransfer::ID_CUSTOMER];

        // Act
        $idsOfCustomer = $this->getIds((new CustomerItemNumberConditionsTransfer())->addIdCustomer($idCustomer));
        $idsOfOtherCustomer = $this->getIds((new CustomerItemNumberConditionsTransfer())->addIdCustomer($idCustomer + 1000000));

        // Assert
        $this->assertSame([$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()], $idsOfCustomer);
        $this->assertSame([], $idsOfOtherCustomer);
    }

    /**
     * The Back Office list opens sorted by the last change, so this sort field is pinned on its own.
     */
    public function testGetCustomerItemNumberCollectionSortsByUpdatedAt(): void
    {
        // Arrange
        $firstTransfer = $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->productConcreteTransfer, 'P-1');
        $secondTransfer = $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->secondProductConcreteTransfer, 'P-2');
        $thirdTransfer = $this->haveCompanyCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct(), 'P-3');
        $this->tester->getCustomerItemNumberEntity($secondTransfer->getIdCustomerItemNumberOrFail())->setUpdatedAt('2030-01-01 00:00:00')->save();
        $this->tester->getCustomerItemNumberEntity($firstTransfer->getIdCustomerItemNumberOrFail())->setUpdatedAt('2029-01-01 00:00:00')->save();
        $this->tester->getCustomerItemNumberEntity($thirdTransfer->getIdCustomerItemNumberOrFail())->setUpdatedAt('2028-01-01 00:00:00')->save();

        // Act
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            $this->createCriteria((new CustomerItemNumberConditionsTransfer())->addOwnerKey($firstTransfer->getOwnerKeyOrFail()))
                ->addSort((new SortTransfer())->setField(CustomerItemNumberTransfer::UPDATED_AT)->setIsAscending(false))
                ->setPagination((new PaginationTransfer())->setLimit(2)->setOffset(1)),
        );

        // Assert
        $this->assertSame(3, $customerItemNumberCollectionTransfer->getPaginationOrFail()->getNbResults());
        $this->assertSame(
            [$firstTransfer->getIdCustomerItemNumberOrFail(), $thirdTransfer->getIdCustomerItemNumberOrFail()],
            array_map(
                static fn (CustomerItemNumberTransfer $customerItemNumberTransfer): ?int => $customerItemNumberTransfer->getIdCustomerItemNumber(),
                $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getArrayCopy(),
            ),
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    protected function getSupportedOwnerLevelsDataProvider(): array
    {
        return [
            'company' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY],
            'company business unit' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT],
            'customer' => [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function createOwnerSeed(string $ownerLevel): array
    {
        $idCompany = $this->companyTransfer->getIdCompanyOrFail();

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            $idCompanyBusinessUnit = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer)->getIdCompanyBusinessUnitOrFail();

            return [
                CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
                CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idCompanyBusinessUnit,
                CustomerItemNumberTransfer::OWNER_KEY => sprintf('bu%d', $idCompanyBusinessUnit),
            ];
        }

        if ($ownerLevel === ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER) {
            $idCustomer = $this->tester->haveCustomerWithCompanyUser($this->companyTransfer)->getIdCustomerOrFail();

            return [
                CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
                CustomerItemNumberTransfer::ID_CUSTOMER => $idCustomer,
                CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d-cu%d', $idCompany, $idCustomer),
            ];
        }

        return [
            CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d', $idCompany),
        ];
    }

    /**
     * @param array<string, mixed> $ownerSeed
     */
    protected function haveOwnerCustomerItemNumber(
        array $ownerSeed,
        string $itemNumber,
        bool $isActive = true,
        string $source = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
    ): CustomerItemNumberTransfer {
        return $this->tester->haveCustomerItemNumber($ownerSeed + [
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->tester->haveProduct()->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => $isActive,
            CustomerItemNumberTransfer::SOURCE => $source,
        ]);
    }

    /**
     * @return list<int>
     */
    protected function getIds(CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer): array
    {
        $customerItemNumberCollectionTransfer = $this->tester->getFacade()->getCustomerItemNumberCollection(
            $this->createCriteria($customerItemNumberConditionsTransfer),
        );

        return array_map(
            static fn (CustomerItemNumberTransfer $customerItemNumberTransfer): int => $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            array_values($customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getArrayCopy()),
        );
    }

    protected function createCriteria(CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer): CustomerItemNumberCriteriaTransfer
    {
        return (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions($customerItemNumberConditionsTransfer);
    }

    protected function haveCompanyCustomerItemNumber(
        CompanyTransfer $companyTransfer,
        ProductConcreteTransfer $productConcreteTransfer,
        string $itemNumber,
    ): CustomerItemNumberTransfer {
        return $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d', $companyTransfer->getIdCompanyOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }
}
