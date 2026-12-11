<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Table;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Orm\Zed\Customer\Persistence\Map\SpyCustomerTableMap;
use Orm\Zed\Locale\Persistence\SpyLocaleQuery;
use Orm\Zed\Product\Persistence\SpyProductLocalizedAttributes;
use Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberTableMap;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Propel\Runtime\Map\TableMap;
use Spryker\Zed\Gui\Communication\Table\TableConfiguration;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\CustomerItemNumberLabel;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerItemNumberCellFormatter;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerNameFormatter;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Url\CustomerItemNumberUrlBuilder;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Table
 * @group CustomerItemNumberTableTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberTableTest extends Unit
{
    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::COL_COMPANY_NAME
     */
    protected const string COL_COMPANY_NAME = 'company_name';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::COL_BUSINESS_UNIT_NAME
     */
    protected const string COL_BUSINESS_UNIT_NAME = 'business_unit_name';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::COL_CUSTOMER
     */
    protected const string COL_CUSTOMER = 'customer';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::COL_PRODUCT_SKU
     */
    protected const string COL_PRODUCT_SKU = 'product_sku';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberLabel::LABEL_ACTIVE
     */
    protected const string LABEL_ACTIVE = 'Active';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberLabel::LABEL_INACTIVE
     */
    protected const string LABEL_INACTIVE = 'Inactive';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::LABEL_EMPTY_VALUE
     */
    protected const string LABEL_EMPTY_VALUE = "\u{2014}";

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::COL_ACTIONS
     */
    protected const string COL_ACTIONS = 'actions';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::BUTTON_EDIT
     */
    protected const string BUTTON_EDIT = 'Edit';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::BUTTON_ACTIVATE
     */
    protected const string BUTTON_ACTIVATE = 'Activate';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::BUTTON_DEACTIVATE
     */
    protected const string BUTTON_DEACTIVATE = 'Deactivate';

    protected const string OWNER_KEY_COMPANY_PATTERN = 'c%d';

    protected const string OWNER_KEY_BUSINESS_UNIT_PATTERN = 'bu%d';

    protected const string OWNER_KEY_CUSTOMER_PATTERN = 'c%d-cu%d';

    protected const string ITEM_NUMBER_PREFIX = 'CIN-TABLE-';

    protected const string UPDATED_BY = 'Admin Spryker';

    protected const string FORMAT_CUSTOMER_WITH_EMAIL = '%s %s (%s)';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::FORMAT_PRODUCT_LINK
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::URL_PRODUCT_VIEW
     */
    protected const string FORMAT_PRODUCT_LINK
        = '<a href="/product-management/view/variant?id-product-abstract=%d&amp;id-product=%d" target="_blank" rel="noopener">%s</a>';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::FORMAT_SKU_WITH_PRODUCT_NAME
     */
    protected const string FORMAT_SKU_WITH_PRODUCT_NAME = '%s <span class="text-muted">(%s)</span>';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::FORMAT_OWNER_LINK
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::URL_COMPANY_VIEW
     */
    protected const string FORMAT_COMPANY_LINK
        = '<a href="/company-gui/edit-company/index?id-company=%d" target="_blank" rel="noopener">%s</a>';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::FORMAT_OWNER_LINK
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::URL_BUSINESS_UNIT_VIEW
     */
    protected const string FORMAT_BUSINESS_UNIT_LINK
        = '<a href="/company-business-unit-gui/edit-company-business-unit?id-company-business-unit=%d" target="_blank" rel="noopener">%s</a>';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::FORMAT_OWNER_LINK
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Table\CustomerItemNumberTable::URL_CUSTOMER_VIEW
     */
    protected const string FORMAT_CUSTOMER_LINK
        = '<a href="/customer/view?id-customer=%d" target="_blank" rel="noopener">%s</a>';

    protected const string COMPANY_NAME_WITH_MARKUP = 'Ekubo <script>alert(1)</script>';

    protected const string COMPANY_NAME_WITH_MARKUP_ENCODED
        = 'Ekubo &lt;script&gt;alert(1)&lt;/script&gt;';

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testListShowsTheOwnerCompanyTheItemNumberTheProductSkuTheStatusTheSourceAndTheLastChange(): void
    {
        // Act
        $tableHeader = $this->createTable()->getConfiguredTable()->getHeader();

        // Assert
        $this->assertSame([
            static::COL_COMPANY_NAME,
            SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER,
            static::COL_PRODUCT_SKU,
            SpyCustomerItemNumberTableMap::COL_IS_ACTIVE,
            SpyCustomerItemNumberTableMap::COL_SOURCE,
            SpyCustomerItemNumberTableMap::COL_UPDATED_BY,
            SpyCustomerItemNumberTableMap::COL_UPDATED_AT,
            static::COL_ACTIONS,
        ], array_keys($tableHeader));
    }

    public function testListAddsTheBusinessUnitColumnNextToTheCompanyColumnAtBusinessUnitOwnerLevel(): void
    {
        // Act
        $headerKeys = array_keys(
            $this->createTable(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT)
                ->getConfiguredTable()
                ->getHeader(),
        );

        // Assert
        $this->assertSame(
            [static::COL_COMPANY_NAME, static::COL_BUSINESS_UNIT_NAME],
            array_slice($headerKeys, 0, 2),
        );
        $this->assertNotContains(static::COL_CUSTOMER, $headerKeys);
    }

    public function testListAddsTheCustomerColumnNextToTheCompanyColumnAtCustomerOwnerLevel(): void
    {
        // Act
        $headerKeys = array_keys(
            $this->createTable(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER)
                ->getConfiguredTable()
                ->getHeader(),
        );

        // Assert
        $this->assertSame(
            [static::COL_COMPANY_NAME, static::COL_CUSTOMER],
            array_slice($headerKeys, 0, 2),
        );
        $this->assertNotContains(static::COL_BUSINESS_UNIT_NAME, $headerKeys);
    }

    public function testListIsSortedByTheDateOfTheLastChangeWithTheNewestFirst(): void
    {
        // Act
        $defaultSortField = $this->createTable()->getConfiguredTable()->getDefaultSortField();

        // Assert
        $this->assertSame(
            [SpyCustomerItemNumberTableMap::COL_UPDATED_AT => TableConfiguration::SORT_DESC],
            $defaultSortField,
        );
    }

    public function testListLeavesTheChoiceOfTheSimplePaginationToTheProject(): void
    {
        // Act
        $isSimplePaginationEnabled = $this->createTable()->getConfiguredTable()->isSimplePaginationEnabled();

        // Assert
        $this->assertNull($isSimplePaginationEnabled);
    }

    public function testSearchAlsoCoversTheCustomerNameAndEmailAtCustomerOwnerLevel(): void
    {
        // Act
        $searchableColumns = $this->createTable(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER)
            ->getConfiguredTable()
            ->getSearchable();

        // Assert
        $this->assertContains(SpyCustomerTableMap::COL_FIRST_NAME, $searchableColumns);
        $this->assertContains(SpyCustomerTableMap::COL_LAST_NAME, $searchableColumns);
        $this->assertContains(SpyCustomerTableMap::COL_EMAIL, $searchableColumns);
    }

    /**
     * The company name comes from the joined company, not from the item number row, so a missing join or a
     * missing selected column leaves the column silently empty rather than failing.
     */
    public function testARowCarriesTheNameOfTheCompanyThatOwnsTheItemNumber(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf(
                static::FORMAT_COMPANY_LINK,
                $companyTransfer->getIdCompanyOrFail(),
                $companyTransfer->getNameOrFail(),
            ),
            $row[static::COL_COMPANY_NAME],
        );
    }

    public function testARowCarriesTheNameOfTheBusinessUnitThatOwnsTheItemNumberAtBusinessUnitOwnerLevel(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer);
        $idCompanyBusinessUnit = $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idCompanyBusinessUnit,
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(static::OWNER_KEY_BUSINESS_UNIT_PATTERN, $idCompanyBusinessUnit),
        ]);

        // Act
        $row = $this->findRowByItemNumber(
            $itemNumber,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf(
                static::FORMAT_BUSINESS_UNIT_LINK,
                $idCompanyBusinessUnit,
                $companyBusinessUnitTransfer->getNameOrFail(),
            ),
            $row[static::COL_BUSINESS_UNIT_NAME],
        );
    }

    public function testARowCarriesTheNameAndEmailOfTheCustomerThatOwnsTheItemNumberAtCustomerOwnerLevel(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $customerTransfer = $this->tester->haveCustomer();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(
                static::OWNER_KEY_CUSTOMER_PATTERN,
                $companyTransfer->getIdCompanyOrFail(),
                $customerTransfer->getIdCustomerOrFail(),
            ),
        ]);

        // Act
        $row = $this->findRowByItemNumber(
            $itemNumber,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        );

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf(
                static::FORMAT_CUSTOMER_LINK,
                $customerTransfer->getIdCustomerOrFail(),
                sprintf(
                    static::FORMAT_CUSTOMER_WITH_EMAIL,
                    $customerTransfer->getFirstNameOrFail(),
                    $customerTransfer->getLastNameOrFail(),
                    $customerTransfer->getEmailOrFail(),
                ),
            ),
            $row[static::COL_CUSTOMER],
        );
    }

    /**
     * A column the table does not declare raw is escaped before it is printed, which would show the owner
     * link as its own markup instead of a link.
     */
    public function testTheOwnerColumnsOfTheConfiguredOwnerLevelArePrintedAsTheyStand(): void
    {
        // Act
        $rawColumns = $this->createTable(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        )->getConfiguredTable()->getRawColumns();

        // Assert
        $this->assertContains(static::COL_COMPANY_NAME, $rawColumns);
        $this->assertContains(static::COL_BUSINESS_UNIT_NAME, $rawColumns);
    }

    public function testTheCustomerColumnIsPrintedAsItStandsAtCustomerOwnerLevel(): void
    {
        // Act
        $rawColumns = $this->createTable(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        )->getConfiguredTable()->getRawColumns();

        // Assert
        $this->assertContains(static::COL_CUSTOMER, $rawColumns);
    }

    /**
     * The business unit of a row is optional, so the list has rows with none. A link built from a missing id
     * would address the business unit page without one and answer with a redirect, not with the owner.
     */

    /**
     * An owner name is import and operator data, and the owner columns are printed as they stand, so this is
     * the place that has to encode it.
     */
    public function testTheCompanyColumnEncodesACompanyNameThatCarriesMarkup(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $companyTransfer = $this->tester->haveCompanyWithKey(static::COMPANY_NAME_WITH_MARKUP);
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf(
                static::FORMAT_COMPANY_LINK,
                $companyTransfer->getIdCompanyOrFail(),
                static::COMPANY_NAME_WITH_MARKUP_ENCODED,
            ),
            $row[static::COL_COMPANY_NAME],
        );
    }

    public function testTheStatusOfAnActiveItemNumberReadsActive(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(static::LABEL_ACTIVE, $row[SpyCustomerItemNumberTableMap::COL_IS_ACTIVE]);
    }

    /**
     * Inactive is stored as the boolean `false`, which reads as empty in PHP, so a status built on a truthiness
     * check rather than on the column value would label every row Active.
     */
    public function testTheStatusOfAnInactiveItemNumberReadsInactive(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => false,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(static::LABEL_INACTIVE, $row[SpyCustomerItemNumberTableMap::COL_IS_ACTIVE]);
    }

    /**
     * @dataProvider provideSourcesWithTheirLabel
     */
    public function testTheSourceColumnShowsTheLabelOfTheSourceOfTheLastChange(string $source, string $expectedLabel): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::SOURCE => $source,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame($expectedLabel, $row[SpyCustomerItemNumberTableMap::COL_SOURCE]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function provideSourcesWithTheirLabel(): array
    {
        return [
            'import' => [SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT, 'Import'],
            'back office' => [SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE, 'Back Office'],
            'storefront' => [SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT, 'Storefront'],
        ];
    }

    public function testTheUpdatedByColumnShowsTheNameOfTheUserWhoMadeTheLastChange(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
            CustomerItemNumberTransfer::UPDATED_BY => static::UPDATED_BY,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(static::UPDATED_BY, $row[SpyCustomerItemNumberTableMap::COL_UPDATED_BY]);
    }

    /**
     * An import records no user, so the column would otherwise be an empty cell with no way to tell it apart
     * from a change whose user name failed to save.
     */
    public function testTheUpdatedByColumnShowsADashForARowAnImportWrote(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(static::LABEL_EMPTY_VALUE, $row[SpyCustomerItemNumberTableMap::COL_UPDATED_BY]);
    }

    /**
     * The row carries both a created and an updated timestamp, and both are raw database values until they go
     * through the formatter, so this pins the column AND the formatting.
     */
    public function testTheLastChangeColumnShowsTheUpdatedTimestampInTheConfiguredDateFormat(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $customerItemNumberTransfer = $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity(
            $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
        );
        $expectedLastChange = $this->tester->getLocator()->utilDateTime()->service()
            ->formatDateTime($customerItemNumberEntity->getUpdatedAt());

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame($expectedLastChange, $row[SpyCustomerItemNumberTableMap::COL_UPDATED_AT]);
    }

    public function testAnActiveRowOffersEditAndDeactivate(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf('%s %s', static::BUTTON_EDIT, static::BUTTON_DEACTIVATE),
            $row[static::COL_ACTIONS],
        );
    }

    /**
     * Deactivate contains the word Activate, so the two buttons are asserted on the whole action cell rather
     * than on a substring, which would pass for either one.
     */
    public function testAnInactiveRowOffersEditAndActivate(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => false,
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf('%s %s', static::BUTTON_EDIT, static::BUTTON_ACTIVATE),
            $row[static::COL_ACTIONS],
        );
    }

    /**
     * The name join is scoped to the current locale, which is what keeps it to one row. An unscoped join would
     * list the item number once per locale its product is named in.
     */
    public function testAnItemNumberIsListedOnceWhenItsProductIsNamedInSeveralLocales(): void
    {
        // Arrange
        $localeIds = $this->findLocaleIds();

        if (count($localeIds) < 2) {
            $this->markTestSkipped('The store has one locale, so a product cannot be named in several locales.');
        }

        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();

        foreach ($localeIds as $idLocale) {
            $this->haveProductLocalizedAttributes($productConcreteTransfer->getIdProductConcreteOrFail(), $idLocale);
        }

        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $rows = $this->findRowsByItemNumber($itemNumber);

        // Assert
        $this->assertCount(1, $rows, sprintf('The list repeats the item number "%s" once per locale.', $itemNumber));
    }

    /**
     * A product with no name in any locale must keep its item number in the list, which is what makes the
     * localized join a LEFT one.
     */
    public function testAnItemNumberStaysInTheListWhenItsProductHasNoNameAtAll(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertStringContainsString($productConcreteTransfer->getSkuOrFail(), $row[static::COL_PRODUCT_SKU]);
    }

    /**
     * The link addresses the concrete product, which needs the id of its abstract alongside its own, so a
     * product column that carried only the item number row would have no way to build it.
     */
    public function testTheProductColumnLinksTheSkuToTheProductViewPageOfTheConcreteProduct(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf(
                static::FORMAT_PRODUCT_LINK,
                $productConcreteTransfer->getFkProductAbstractOrFail(),
                $productConcreteTransfer->getIdProductConcreteOrFail(),
                $productConcreteTransfer->getSkuOrFail(),
            ),
            $row[static::COL_PRODUCT_SKU],
        );
    }

    public function testTheProductColumnShowsTheProductNameOfTheCurrentLocaleNextToTheSku(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $productName = $this->haveProductLocalizedAttributes(
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $this->getIdCurrentLocale(),
        );
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertSame(
            sprintf(
                static::FORMAT_SKU_WITH_PRODUCT_NAME,
                sprintf(
                    static::FORMAT_PRODUCT_LINK,
                    $productConcreteTransfer->getFkProductAbstractOrFail(),
                    $productConcreteTransfer->getIdProductConcreteOrFail(),
                    $productConcreteTransfer->getSkuOrFail(),
                ),
                $productName,
            ),
            $row[static::COL_PRODUCT_SKU],
        );
    }

    /**
     * The column and the name search read the same locale-scoped join, so a name the list cannot show is also
     * a name the search cannot find.
     */
    public function testTheProductColumnShowsNoNameWhenTheProductIsNamedOnlyInAnotherLocale(): void
    {
        // Arrange
        $idOtherLocale = $this->findIdLocaleOtherThanCurrent();

        if ($idOtherLocale === null) {
            $this->markTestSkipped('The store has one locale, so a product cannot be named only in another one.');
        }

        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $productName = $this->haveProductLocalizedAttributes(
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $idOtherLocale,
        );
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $row = $this->findRowByItemNumber($itemNumber);

        // Assert
        $this->assertNotNull($row, sprintf('The list does not show the item number "%s".', $itemNumber));
        $this->assertStringNotContainsString($productName, $row[static::COL_PRODUCT_SKU]);
    }

    public function testSearchByProductNameFindsTheItemNumbersOfTheNamedProduct(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $productName = $this->haveProductLocalizedAttributes(
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $this->getIdCurrentLocale(),
        );
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersMatching($productName);

        // Assert
        $this->assertSame([$itemNumber], $itemNumbers);
    }

    /**
     * The search term goes into raw SQL, so a searchable column that names a table the query does not join
     * fails as a database error rather than as an empty result.
     */
    public function testSearchByProductNameDoesNotFindAProductNamedOnlyInAnotherLocale(): void
    {
        // Arrange
        $idOtherLocale = $this->findIdLocaleOtherThanCurrent();

        if ($idOtherLocale === null) {
            $this->markTestSkipped('The store has one locale, so a product cannot be named only in another one.');
        }

        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $productName = $this->haveProductLocalizedAttributes(
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $idOtherLocale,
        );
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersMatching($productName);

        // Assert
        $this->assertNotContains($itemNumber, $itemNumbers);
    }

    public function testSearchByItemNumberFindsTheItemNumber(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber]);

        // Act
        $itemNumbers = $this->findItemNumbersMatching($itemNumber);

        // Assert
        $this->assertSame([$itemNumber], $itemNumbers);
    }

    public function testSearchByProductSkuFindsTheItemNumbersOfThatProduct(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersMatching($productConcreteTransfer->getSkuOrFail());

        // Assert
        $this->assertSame([$itemNumber], $itemNumbers);
    }

    /**
     * @return list<string>
     */
    protected function findItemNumbersMatching(string $searchTerm): array
    {
        $itemNumbers = [];

        foreach ($this->createTable()->findCustomerItemNumberRowsMatching($searchTerm) as $row) {
            $itemNumbers[] = $row[SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER];
        }

        return $itemNumbers;
    }

    /**
     * Inactive is stored as the boolean `false`, which reads as empty in PHP, so a status filter that treats
     * its value as a truthiness check would drop the condition and list both statuses.
     *
     * @dataProvider provideStatusesWithTheirCounterpart
     */
    public function testTheStatusFilterNarrowsTheListToTheChosenStatus(bool $isActive): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => $isActive,
        ]);
        $otherItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $otherItemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => !$isActive,
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersWithConditions(
            (new CustomerItemNumberConditionsTransfer())->setIsActive($isActive),
        );

        // Assert
        $this->assertContains($itemNumber, $itemNumbers);
        $this->assertNotContains($otherItemNumber, $itemNumbers);
    }

    /**
     * @return array<string, array{0: bool}>
     */
    public static function provideStatusesWithTheirCounterpart(): array
    {
        return [
            'active' => [true],
            'inactive' => [false],
        ];
    }

    /**
     * No filter means no condition, so both statuses stay in the list.
     */
    public function testAnEmptyFilterLeavesBothStatusesInTheList(): void
    {
        // Arrange
        $activeItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $activeItemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);
        $inactiveItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $inactiveItemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => false,
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersWithConditions(new CustomerItemNumberConditionsTransfer());

        // Assert
        $this->assertContains($activeItemNumber, $itemNumbers);
        $this->assertContains($inactiveItemNumber, $itemNumbers);
    }

    public function testTheSourceFilterNarrowsTheListToTheChosenSources(): void
    {
        // Arrange
        $backOfficeItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $backOfficeItemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
        ]);
        $storefrontItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $storefrontItemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT,
        ]);
        $importItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $importItemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersWithConditions(
            (new CustomerItemNumberConditionsTransfer())->setSources([
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT,
            ]),
        );

        // Assert
        $this->assertContains($backOfficeItemNumber, $itemNumbers);
        $this->assertContains($storefrontItemNumber, $itemNumbers);
        $this->assertNotContains($importItemNumber, $itemNumbers);
    }

    /**
     * No filter means no condition, so every source stays in the list.
     */
    public function testAnEmptyFilterLeavesEverySourceInTheList(): void
    {
        // Arrange
        $backOfficeItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $backOfficeItemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
        ]);
        $importItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $importItemNumber,
            CustomerItemNumberTransfer::SOURCE => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersWithConditions(new CustomerItemNumberConditionsTransfer());

        // Assert
        $this->assertContains($backOfficeItemNumber, $itemNumbers);
        $this->assertContains($importItemNumber, $itemNumbers);
    }

    /**
     * The filter form submits to the list page, but the table loads its rows over AJAX from its own URL.
     * A filter the page applied but left off that URL is a list that answers every request unfiltered.
     */
    public function testTheTableUrlCarriesTheSubmittedFilterSoTheAjaxRequestIsNarrowedToo(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer);
        $customerItemNumberConditionsTransfer = (new CustomerItemNumberConditionsTransfer())
            ->setCompanyIds([$companyTransfer->getIdCompanyOrFail()])
            ->setBusinessUnitIds([$companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail()])
            ->setSources([SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE])
            ->setIsActive(false);

        // Act
        $url = $this->createTable(null, $customerItemNumberConditionsTransfer)->getConfiguredTable()->getUrl();

        // Assert
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame(
            [
                CustomerItemNumberConditionsTransfer::COMPANY_IDS => [(string)$companyTransfer->getIdCompanyOrFail()],
                CustomerItemNumberConditionsTransfer::BUSINESS_UNIT_IDS => [
                    (string)$companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
                ],
                CustomerItemNumberConditionsTransfer::SOURCES => [
                    SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
                ],
                CustomerItemNumberConditionsTransfer::IS_ACTIVE => '0',
            ],
            $query[CustomerItemNumberTableFilterForm::BLOCK_PREFIX] ?? [],
        );
    }

    public function testTheTableUrlCarriesNoFilterWhenTheListIsUnfiltered(): void
    {
        // Act
        $url = $this->createTable()->getConfiguredTable()->getUrl();

        // Assert
        $this->assertStringNotContainsString('?', $url);
    }

    public function testTheCompanyFilterNarrowsTheListToTheChosenCompanies(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
        ]);
        $otherItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $otherItemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $this->tester->haveCompanyWithKey()->getIdCompanyOrFail(),
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersWithConditions(
            (new CustomerItemNumberConditionsTransfer())->setCompanyIds([$companyTransfer->getIdCompanyOrFail()]),
        );

        // Assert
        $this->assertContains($itemNumber, $itemNumbers);
        $this->assertNotContains($otherItemNumber, $itemNumbers);
    }

    public function testTheBusinessUnitFilterNarrowsTheListToTheChosenBusinessUnitsAtBusinessUnitOwnerLevel(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $idCompany = $companyTransfer->getIdCompanyOrFail();
        $idCompanyBusinessUnit = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer)
            ->getIdCompanyBusinessUnitOrFail();
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idCompanyBusinessUnit,
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(static::OWNER_KEY_BUSINESS_UNIT_PATTERN, $idCompanyBusinessUnit),
        ]);
        $idOtherCompanyBusinessUnit = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer)
            ->getIdCompanyBusinessUnitOrFail();
        $otherItemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $otherItemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $idCompany,
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idOtherCompanyBusinessUnit,
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(static::OWNER_KEY_BUSINESS_UNIT_PATTERN, $idOtherCompanyBusinessUnit),
        ]);

        // Act
        $itemNumbers = $this->findItemNumbersWithConditions(
            (new CustomerItemNumberConditionsTransfer())->setBusinessUnitIds([$idCompanyBusinessUnit]),
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );

        // Assert
        $this->assertContains($itemNumber, $itemNumbers);
        $this->assertNotContains($otherItemNumber, $itemNumbers);
    }

    /**
     * @return list<string>
     */
    protected function findItemNumbersWithConditions(
        CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer,
        ?string $ownerLevel = null
    ): array {
        $itemNumbers = [];
        $table = $this->createTable($ownerLevel, $customerItemNumberConditionsTransfer);

        foreach ($table->findCustomerItemNumberRows() as $row) {
            $itemNumbers[] = $row[SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER];
        }

        return $itemNumbers;
    }

    protected function getIdCurrentLocale(): int
    {
        return $this->tester->getLocator()->locale()->facade()->getCurrentLocale()->getIdLocaleOrFail();
    }

    protected function findIdLocaleOtherThanCurrent(): ?int
    {
        $idCurrentLocale = $this->getIdCurrentLocale();

        foreach ($this->findLocaleIds() as $idLocale) {
            if ($idLocale !== $idCurrentLocale) {
                return $idLocale;
            }
        }

        return null;
    }

    /**
     * @return list<int>
     */
    protected function findLocaleIds(): array
    {
        $localeIds = [];

        foreach (SpyLocaleQuery::create()->filterByIsActive(true)->limit(2)->find() as $localeEntity) {
            $localeIds[] = $localeEntity->getIdLocale();
        }

        return $localeIds;
    }

    protected function haveProductLocalizedAttributes(int $idProductConcrete, int $idLocale): string
    {
        $productName = uniqid('Product name ', true);

        (new SpyProductLocalizedAttributes())
            ->setFkProduct($idProductConcrete)
            ->setFkLocale($idLocale)
            ->setName($productName)
            ->setAttributes('{}')
            ->save();

        return $productName;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function findRowsByItemNumber(string $itemNumber): array
    {
        $rows = [];

        foreach ($this->createTable()->findCustomerItemNumberRows() as $row) {
            if ($row[SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER] === $itemNumber) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * The facade narrows every read to the configured owner level. A list that showed a row of another level
     * would offer an Edit that the edit page then answers with "not found".
     */
    public function testTheListLeavesOutABusinessUnitRowAtCompanyOwnerLevel(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer);
        $idCompanyBusinessUnit = $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail();
        $this->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $idCompanyBusinessUnit,
            CustomerItemNumberTransfer::OWNER_KEY => sprintf(static::OWNER_KEY_BUSINESS_UNIT_PATTERN, $idCompanyBusinessUnit),
        ]);

        // Act
        $row = $this->findRowByItemNumber(
            $itemNumber,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
        );

        // Assert
        $this->assertNull($row, sprintf('The list shows the business unit item number "%s" at company owner level.', $itemNumber));
    }

    /**
     * The facade reads and saves nothing for an owner level the module does not know. The query of the table
     * recognizes company-level rows as "not business unit and not customer", so without a guard it would list
     * them for such a level and offer an Edit that answers "not found".
     */
    public function testTheListIsEmptyWhenTheConfiguredOwnerLevelIsNotSupported(): void
    {
        // Arrange
        $this->haveCustomerItemNumber([CustomerItemNumberTransfer::ITEM_NUMBER => $this->createItemNumber()]);

        // Act
        $rows = $this->createTable('unknown_level')->getPreparedRows();

        // Assert
        $this->assertSame([], $rows);
    }

    public function testTheListLeavesOutACompanyRowAtBusinessUnitOwnerLevel(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber]);

        // Act
        $row = $this->findRowByItemNumber(
            $itemNumber,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );

        // Assert
        $this->assertNull($row, sprintf('The list shows the company item number "%s" at business unit owner level.', $itemNumber));
    }

    public function testTheListLeavesOutACompanyRowAtCustomerOwnerLevel(): void
    {
        // Arrange
        $itemNumber = $this->createItemNumber();
        $this->haveCustomerItemNumber([CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber]);

        // Act
        $row = $this->findRowByItemNumber(
            $itemNumber,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        );

        // Assert
        $this->assertNull($row, sprintf('The list shows the company item number "%s" at customer owner level.', $itemNumber));
    }

    protected function createItemNumber(): string
    {
        return uniqid(static::ITEM_NUMBER_PREFIX, true);
    }

    /**
     * @param array<string, mixed> $seed
     */
    protected function haveCustomerItemNumber(array $seed): CustomerItemNumberTransfer
    {
        $seed[CustomerItemNumberTransfer::ID_COMPANY] ??= $this->tester->haveCompanyWithKey()->getIdCompanyOrFail();
        $seed[CustomerItemNumberTransfer::OWNER_KEY] ??= sprintf(
            static::OWNER_KEY_COMPANY_PATTERN,
            $seed[CustomerItemNumberTransfer::ID_COMPANY],
        );
        $seed[CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE] ??= $this->tester->haveProduct()->getIdProductConcreteOrFail();

        return $this->tester->haveCustomerItemNumber($seed);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function findRowByItemNumber(string $itemNumber, ?string $ownerLevel = null): ?array
    {
        foreach ($this->createTable($ownerLevel)->findCustomerItemNumberRows() as $row) {
            if ($row[SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER] === $itemNumber) {
                return $row;
            }
        }

        return null;
    }

    protected function createTable(
        ?string $ownerLevel = null,
        ?CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer = null
    ): CustomerItemNumberTable {
        $productExperienceManagementConfigMock = $this->createMock(ProductExperienceManagementConfig::class);
        $productExperienceManagementConfigMock->method('getCustomerItemNumberOwnerLevel')->willReturn(
            $ownerLevel ?? SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
        );

        return new class (
            SpyCustomerItemNumberQuery::create(),
            $this->tester->getLocator()->utilDateTime()->service(),
            $productExperienceManagementConfigMock,
            $this->tester->getLocator()->locale()->facade(),
            $customerItemNumberConditionsTransfer ?? new CustomerItemNumberConditionsTransfer(),
            new CustomerItemNumberCellFormatter(new CustomerItemNumberUrlBuilder(), new CustomerNameFormatter()),
        ) extends CustomerItemNumberTable {
            public function getConfiguredTable(): TableConfiguration
            {
                return $this->configure(new TableConfiguration());
            }

            /**
             * @return array<int, array<string, mixed>>
             */
            public function getPreparedRows(): array
            {
                return $this->prepareData(new TableConfiguration());
            }

            /**
             * @return list<array<string, mixed>>
             */
            public function findCustomerItemNumberRows(): array
            {
                $rows = [];
                $customerItemNumberRows = $this->prepareQuery()
                    ->find()
                    ->toArray(null, false, TableMap::TYPE_COLNAME);

                foreach ($customerItemNumberRows as $customerItemNumberRow) {
                    $rows[] = $this->formatRow($customerItemNumberRow);
                }

                return $rows;
            }

            /**
             * The search term, the paging and the ordering all reach the Gui table through the request, so a
             * search is exercised by handing it one and going through `runQuery()` rather than around it.
             *
             * @return list<array<string, mixed>>
             */
            public function findCustomerItemNumberRowsMatching(string $searchTerm): array
            {
                $this->request = Request::create('/', Request::METHOD_GET, [
                    'search' => ['value' => $searchTerm],
                    'length' => 1000,
                    'start' => 0,
                ]);

                return $this->runQuery($this->prepareQuery(), $this->configure(new TableConfiguration()));
            }

            /**
             * Twig is not booted in a unit test, so the status and the source are asserted on the plain labels.
             */
            protected function formatStatus(bool $isActive): string
            {
                return $isActive ? CustomerItemNumberLabel::LABEL_ACTIVE : CustomerItemNumberLabel::LABEL_INACTIVE;
            }

            protected function formatSource(string $source): string
            {
                return CustomerItemNumberLabel::SOURCE_LABELS[$source] ?? $source;
            }

            // phpcs:disable SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- AbstractTable declares no native type for these two parameters, so adding one here is a fatal LSP violation.

            /**
             * The button markup is rendered by Twig, so the two button builders return their title and the
             * action cell is asserted on which buttons a row offers.
             *
             * @param string $url
             * @param string $title
             * @param array<string, mixed> $options
             */
            protected function generateEditButton($url, $title, array $options = []): string
            {
                return $title;
            }

            // phpcs:enable SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint

            /**
             * @param \Spryker\Service\UtilText\Model\Url\Url|string $url
             * @param array<string, mixed> $buttonOptions
             * @param array<string, mixed> $formOptions
             */
            protected function generateFormButton(
                $url,
                string $title,
                string $formClassName,
                array $buttonOptions = [],
                array $formOptions = []
            ): string {
                return $title;
            }
        };
    }
}
