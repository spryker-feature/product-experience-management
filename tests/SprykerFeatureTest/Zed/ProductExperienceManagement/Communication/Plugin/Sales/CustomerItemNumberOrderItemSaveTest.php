<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Plugin\Sales;

use Codeception\Test\Unit;
use Generated\Shared\DataBuilder\QuoteBuilder;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Generated\Shared\Transfer\SpySalesOrderEntityTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Spryker\Zed\Sales\SalesDependencyProvider;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\Sales\CustomerItemNumberOrderExpanderPreSavePlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Plugin
 * @group Sales
 * @group CustomerItemNumberOrderItemSaveTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberOrderItemSaveTest extends Unit
{
    protected const string DEFAULT_OMS_PROCESS_NAME = 'Test01';

    protected const string STORE_NAME = 'DE';

    protected const string ITEM_NUMBER_MAPPED = 'ACME-1001';

    protected const int ID_SALES_ORDER_ITEM_OF_A_STORED_LINE = 9999;

    protected const string ITEM_NUMBER_OF_ANOTHER_OWNER = 'FOREIGN-9999';

    protected ProductExperienceManagementCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->configureTestStateMachine([static::DEFAULT_OMS_PROCESS_NAME]);
        $this->tester->setDependency(
            SalesDependencyProvider::ORDER_EXPANDER_PRE_SAVE_PLUGINS,
            [new CustomerItemNumberOrderExpanderPreSavePlugin()],
        );
    }

    /**
     * Only the default owner level is exercised here. Placement resolves its config through the kernel
     * (`AbstractPlugin::getBusinessFactory()`), and `ConfigHelper::mockSharedConfigMethod()` only injects its stub
     * into a facade that a test helper builds, so the reader on this path always sees the configured default.
     * Per-level read behaviour is covered by `Business/Facade/CustomerItemNumber/GetCustomerItemNumberCollectionTest`.
     */
    public function testStoresTheItemNumberOfTheOrderingCustomersOwner(): void
    {
        // Arrange
        $ownerLevel = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY;
        $this->tester->mockCustomerItemNumberOwnerLevel($ownerLevel);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $ownerKey = $this->resolveOwnerKey($companyUserTransfer);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $this->haveCustomerItemNumberOfOwnerLevel($companyUserTransfer, $ownerLevel, $ownerKey, $idProductConcrete, static::ITEM_NUMBER_MAPPED);

        $quoteTransfer = $this->createQuoteTransfer($companyUserTransfer, [$idProductConcrete]);

        // Act
        $saveOrderTransfer = $this->placeOrder($quoteTransfer);

        // Assert
        $this->assertSame(
            [static::ITEM_NUMBER_MAPPED],
            array_values($this->tester->getCustomerItemNumbersIndexedByIdSalesOrderItem($saveOrderTransfer->getIdSalesOrderOrFail())),
        );
    }

    public function testStoresAnItemNumberOnlyForTheMappedItem(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $ownerKey = $this->resolveOwnerKey($companyUserTransfer);
        $idMappedProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $idUnmappedProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $this->haveCustomerItemNumberOfOwnerLevel(
            $companyUserTransfer,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
            $ownerKey,
            $idMappedProductConcrete,
            static::ITEM_NUMBER_MAPPED,
        );

        $quoteTransfer = $this->createQuoteTransfer($companyUserTransfer, [$idMappedProductConcrete, $idUnmappedProductConcrete]);

        // Act
        $saveOrderTransfer = $this->placeOrder($quoteTransfer);

        // Assert
        $this->assertSame(
            [static::ITEM_NUMBER_MAPPED, null],
            array_values($this->tester->getCustomerItemNumbersIndexedByIdSalesOrderItem($saveOrderTransfer->getIdSalesOrderOrFail())),
        );
    }

    public function testStoresNoItemNumbersWithoutACompanyUser(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $quoteTransfer = $this->createQuoteTransfer(null, [$idProductConcrete]);

        // Act
        $saveOrderTransfer = $this->placeOrder($quoteTransfer);

        // Assert
        $this->assertSame(
            [null],
            array_values($this->tester->getCustomerItemNumbersIndexedByIdSalesOrderItem($saveOrderTransfer->getIdSalesOrderOrFail())),
        );
    }

    public function testStoresNoItemNumbersForAnOwnerWithoutMappings(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $quoteTransfer = $this->createQuoteTransfer($companyUserTransfer, [$idProductConcrete]);

        // Act
        $saveOrderTransfer = $this->placeOrder($quoteTransfer);

        // Assert
        $this->assertSame(
            [null],
            array_values($this->tester->getCustomerItemNumbersIndexedByIdSalesOrderItem($saveOrderTransfer->getIdSalesOrderOrFail())),
        );
    }

    /**
     * A cart built by `CustomerReorderWidget` reuses the item transfers of the source order, so the item can already
     * carry the previous order's number. The placement resolution must overwrite it, also when the ordering customer's
     * owner has no mapping at all.
     */
    public function testOverwritesACustomerItemNumberThatTheQuoteItemAlreadyCarries(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $idMappedProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $idUnmappedProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $this->haveCustomerItemNumberOfOwnerLevel(
            $companyUserTransfer,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
            $this->resolveOwnerKey($companyUserTransfer),
            $idMappedProductConcrete,
            static::ITEM_NUMBER_MAPPED,
        );

        $quoteTransfer = $this->createQuoteTransfer($companyUserTransfer, [$idMappedProductConcrete, $idUnmappedProductConcrete]);

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $itemTransfer->setCustomerItemNumber(static::ITEM_NUMBER_OF_ANOTHER_OWNER);
        }

        // Act
        $saveOrderTransfer = $this->placeOrder($quoteTransfer);

        // Assert
        $this->assertSame(
            [static::ITEM_NUMBER_MAPPED, null],
            array_values($this->tester->getCustomerItemNumbersIndexedByIdSalesOrderItem($saveOrderTransfer->getIdSalesOrderOrFail())),
        );
    }

    public function testKeepsTheStoredItemNumberWhenTheMappingChangesAfterThePlacement(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $customerItemNumberTransfer = $this->haveCustomerItemNumberOfOwnerLevel(
            $companyUserTransfer,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
            $this->resolveOwnerKey($companyUserTransfer),
            $idProductConcrete,
            static::ITEM_NUMBER_MAPPED,
        );

        $saveOrderTransfer = $this->placeOrder($this->createQuoteTransfer($companyUserTransfer, [$idProductConcrete]));

        // Act
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $customerItemNumberEntity->delete();

        // Assert
        $this->assertSame(
            [static::ITEM_NUMBER_MAPPED],
            array_values($this->tester->getCustomerItemNumbersIndexedByIdSalesOrderItem($saveOrderTransfer->getIdSalesOrderOrFail())),
        );
    }

    /**
     * An order amendment re-runs the placement hook on a quote that carries the items of the original order. A
     * line that is already stored must keep the number it was given at placement, or a mapping edited after the
     * placement would silently rewrite history (AC2).
     */
    public function testKeepsTheNumberOfALineThatIsAlreadyStoredOnTheOrder(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $this->haveCustomerItemNumberOfOwnerLevel(
            $companyUserTransfer,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
            $this->resolveOwnerKey($companyUserTransfer),
            $idProductConcrete,
            static::ITEM_NUMBER_MAPPED,
        );

        $quoteTransfer = $this->createQuoteTransfer($companyUserTransfer, [$idProductConcrete]);
        $itemTransfer = $quoteTransfer->getItems()->getIterator()->current();
        $itemTransfer->setIdSalesOrderItem(static::ID_SALES_ORDER_ITEM_OF_A_STORED_LINE);
        $itemTransfer->setCustomerItemNumber(static::ITEM_NUMBER_OF_ANOTHER_OWNER);

        // Act
        (new CustomerItemNumberOrderExpanderPreSavePlugin())->expand(new SpySalesOrderEntityTransfer(), $quoteTransfer);

        // Assert
        $this->assertSame(static::ITEM_NUMBER_OF_ANOTHER_OWNER, $itemTransfer->getCustomerItemNumber());
    }

    /**
     * The other half of the amendment contract: a line added by the amendment has no sales order item yet, so it
     * gets the mapping that is valid now.
     */
    public function testResolvesTheNumberOfALineThatIsNotStoredOnTheOrderYet(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $companyUserTransfer = $this->haveCompanyUserOfNewCompany();
        $idStoredProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $idNewProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $this->haveCustomerItemNumberOfOwnerLevel(
            $companyUserTransfer,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
            $this->resolveOwnerKey($companyUserTransfer),
            $idNewProductConcrete,
            static::ITEM_NUMBER_MAPPED,
        );

        $quoteTransfer = $this->createQuoteTransfer($companyUserTransfer, [$idStoredProductConcrete, $idNewProductConcrete]);
        $itemTransfers = array_values($quoteTransfer->getItems()->getArrayCopy());
        $itemTransfers[0]->setIdSalesOrderItem(static::ID_SALES_ORDER_ITEM_OF_A_STORED_LINE);

        // Act
        (new CustomerItemNumberOrderExpanderPreSavePlugin())->expand(new SpySalesOrderEntityTransfer(), $quoteTransfer);

        // Assert
        $this->assertSame(static::ITEM_NUMBER_MAPPED, $itemTransfers[1]->getCustomerItemNumber());
    }

    protected function placeOrder(QuoteTransfer $quoteTransfer): SaveOrderTransfer
    {
        return $this->tester->haveOrderFromQuote($quoteTransfer, static::DEFAULT_OMS_PROCESS_NAME);
    }

    protected function haveCompanyUserOfNewCompany(): CompanyUserTransfer
    {
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer);
        $customerTransfer = $this->tester->haveCustomer();

        return $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
        ]);
    }

    protected function resolveOwnerKey(CompanyUserTransfer $companyUserTransfer): string
    {
        $ownerKey = $this->tester->buildCustomerItemNumberOwnerKey(
            (new CustomerItemNumberOwnerTransfer())
                ->setIdCompany($companyUserTransfer->getFkCompanyOrFail())
                ->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnitOrFail())
                ->setIdCustomer($companyUserTransfer->getFkCustomerOrFail()),
        );

        $this->assertNotNull($ownerKey);

        return $ownerKey;
    }

    /**
     * A stored row carries only the ids of its own owner level, as the real write path produces and as
     * `ProductExperienceManagementRepository::applyCustomerItemNumberOwnerLevelFilter()` requires. A row with all
     * three ids set matches no owner level at all and is found by nothing.
     */
    protected function haveCustomerItemNumberOfOwnerLevel(
        CompanyUserTransfer $companyUserTransfer,
        string $ownerLevel,
        string $ownerKey,
        int $idProductConcrete,
        string $itemNumber,
    ): CustomerItemNumberTransfer {
        $seed = [
            CustomerItemNumberTransfer::ID_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $ownerKey,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $idProductConcrete,
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ];

        if ($ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            $seed[CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT] = $companyUserTransfer->getFkCompanyBusinessUnitOrFail();
        }

        if ($ownerLevel === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER) {
            $seed[CustomerItemNumberTransfer::ID_CUSTOMER] = $companyUserTransfer->getFkCustomerOrFail();
        }

        return $this->tester->haveCustomerItemNumber($seed);
    }

    /**
     * @param list<int> $productConcreteIds
     */
    protected function createQuoteTransfer(?CompanyUserTransfer $companyUserTransfer, array $productConcreteIds): QuoteTransfer
    {
        $quoteBuilder = (new QuoteBuilder())
            ->withItem()
            ->withBillingAddress()
            ->withShippingAddress()
            ->withTotals()
            ->withCurrency()
            ->withCustomer();

        $productConcreteIdCount = count($productConcreteIds);

        for ($i = 1; $i < $productConcreteIdCount; $i++) {
            $quoteBuilder->withAnotherItem();
        }

        $quoteTransfer = $quoteBuilder->build();
        $quoteTransfer->setStore($this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME]));

        if ($companyUserTransfer !== null) {
            $quoteTransfer->setCustomer(
                (new CustomerTransfer())
                    ->fromArray($quoteTransfer->getCustomerOrFail()->toArray(), true)
                    ->setCompanyUserTransfer($companyUserTransfer),
            );
        }

        foreach ($quoteTransfer->getItems() as $index => $itemTransfer) {
            $itemTransfer->setId($productConcreteIds[$index]);
        }

        return $quoteTransfer;
    }
}
