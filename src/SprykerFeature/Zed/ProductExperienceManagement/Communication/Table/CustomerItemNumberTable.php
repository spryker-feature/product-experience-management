<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Table;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\CompanyBusinessUnit\Persistence\Map\SpyCompanyBusinessUnitTableMap;
use Orm\Zed\Customer\Persistence\Map\SpyCustomerTableMap;
use Orm\Zed\Product\Persistence\Map\SpyProductLocalizedAttributesTableMap;
use Orm\Zed\Product\Persistence\Map\SpyProductTableMap;
use Orm\Zed\ProductExperienceManagement\Persistence\Map\SpyCustomerItemNumberTableMap;
use Orm\Zed\ProductExperienceManagement\Persistence\SpyCustomerItemNumberQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Service\UtilDateTime\UtilDateTimeServiceInterface;
use Spryker\Service\UtilText\Model\Url\Url;
use Spryker\Zed\Gui\Communication\Table\AbstractTable;
use Spryker\Zed\Gui\Communication\Table\TableConfiguration;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\CustomerItemNumberLabel;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberStatusForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerItemNumberCellFormatterInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberTable extends AbstractTable
{
    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::tableAction()
     */
    protected const string URL_TABLE = '/table';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::editAction()
     */
    protected const string URL_EDIT = '/product-experience-management/customer-item-number/edit';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::activateAction()
     */
    protected const string URL_ACTIVATE = '/product-experience-management/customer-item-number/activate';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::deactivateAction()
     */
    protected const string URL_DEACTIVATE = '/product-experience-management/customer-item-number/deactivate';

    protected const string PARAM_ID_CUSTOMER_ITEM_NUMBER = CustomerItemNumberController::PARAM_ID_CUSTOMER_ITEM_NUMBER;

    /**
     * Name the localized attributes join is registered under, which is the Propel relation name because the
     * join carries no alias.
     */
    protected const string JOIN_PRODUCT_LOCALIZED_ATTRIBUTES = 'SpyProductLocalizedAttributes';

    protected const string COL_COMPANY_NAME = 'company_name';

    protected const string COL_BUSINESS_UNIT_NAME = 'business_unit_name';

    protected const string COL_CUSTOMER = 'customer';

    protected const string COL_CUSTOMER_FIRST_NAME = 'customer_first_name';

    protected const string COL_CUSTOMER_LAST_NAME = 'customer_last_name';

    protected const string COL_CUSTOMER_EMAIL = 'customer_email';

    protected const string COL_PRODUCT_SKU = 'product_sku';

    protected const string COL_PRODUCT_NAME = 'product_name';

    protected const string COL_ID_PRODUCT_ABSTRACT = 'id_product_abstract';

    protected const string COL_ACTIONS = 'actions';

    protected const string HEADER_COMPANY = 'Company';

    protected const string HEADER_BUSINESS_UNIT = 'Business unit';

    protected const string HEADER_CUSTOMER = 'Customer';

    protected const string HEADER_ITEM_NUMBER = 'Customer item number';

    protected const string HEADER_PRODUCT_SKU = 'Product SKU';

    protected const string HEADER_STATUS = 'Status';

    protected const string HEADER_SOURCE = 'Source';

    protected const string HEADER_UPDATED_BY = 'Updated by';

    protected const string HEADER_UPDATED = 'Updated';

    protected const string HEADER_ACTIONS = 'Actions';

    protected const string LABEL_CLASS_ACTIVE = 'label-success';

    protected const string LABEL_CLASS_INACTIVE = 'badge-outline-dark';

    protected const string LABEL_CLASS_SOURCE = 'label-default';

    protected const string BUTTON_EDIT = 'Edit';

    protected const string BUTTON_ACTIVATE = 'Activate';

    protected const string BUTTON_DEACTIVATE = 'Deactivate';

    protected const string BUTTON_CLASS_DEACTIVATE = 'btn-outline btn-danger';

    public function __construct(
        protected SpyCustomerItemNumberQuery $customerItemNumberQuery,
        protected UtilDateTimeServiceInterface $utilDateTimeService,
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected LocaleFacadeInterface $localeFacade,
        protected CustomerItemNumberConditionsTransfer $customerItemNumberConditionsTransfer,
        protected CustomerItemNumberCellFormatterInterface $customerItemNumberCellFormatter,
    ) {
    }

    protected function configure(TableConfiguration $config): TableConfiguration
    {
        $config->setUrl($this->buildTableUrl());
        $config->setHeader($this->getTableHeaders());
        $config->setSearchable($this->getSearchableColumns());
        $config->setSortable($this->getSortableColumns());

        $config->setRawColumns($this->getRawColumns());

        $config->setDefaultSortField(SpyCustomerItemNumberTableMap::COL_UPDATED_AT, TableConfiguration::SORT_DESC);

        // The free-text search runs `LIKE '%term%'` over the join of the item numbers with the company, the
        // product and its localized attributes, which no index can serve. Counting that result set twice per
        // request — once unfiltered, once filtered — doubles the cost of every search for a number nobody
        // reads. Simple pagination drops both counts and pages with "next"/"previous" instead.
        $config->setUseSimplePagination(true);

        return $config;
    }

    protected function buildTableUrl(): string
    {
        $submittedFilter = $this->getSubmittedFilter();

        if ($submittedFilter === []) {
            return static::URL_TABLE;
        }

        return Url::generate(
            static::URL_TABLE,
            [CustomerItemNumberTableFilterForm::BLOCK_PREFIX => $submittedFilter],
        )->build();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getSubmittedFilter(): array
    {
        $submittedFilter = [
            CustomerItemNumberConditionsTransfer::COMPANY_IDS => $this->customerItemNumberConditionsTransfer->getCompanyIds(),
            CustomerItemNumberConditionsTransfer::BUSINESS_UNIT_IDS => $this->customerItemNumberConditionsTransfer->getBusinessUnitIds(),
            CustomerItemNumberConditionsTransfer::SOURCES => $this->customerItemNumberConditionsTransfer->getSources(),
            CustomerItemNumberConditionsTransfer::IS_ACTIVE => $this->customerItemNumberConditionsTransfer->getIsActive(),
        ];

        return array_filter(
            $submittedFilter,
            static fn (mixed $value): bool => $value !== null && $value !== [],
        );
    }

    /**
     * @return list<string>
     */
    protected function getRawColumns(): array
    {
        return array_merge(array_keys($this->getOwnerTableHeaders()), [
            static::COL_PRODUCT_SKU,
            SpyCustomerItemNumberTableMap::COL_IS_ACTIVE,
            SpyCustomerItemNumberTableMap::COL_SOURCE,
            static::COL_ACTIONS,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function getTableHeaders(): array
    {
        return $this->getOwnerTableHeaders() + [
            SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER => static::HEADER_ITEM_NUMBER,
            static::COL_PRODUCT_SKU => static::HEADER_PRODUCT_SKU,
            SpyCustomerItemNumberTableMap::COL_IS_ACTIVE => static::HEADER_STATUS,
            SpyCustomerItemNumberTableMap::COL_SOURCE => static::HEADER_SOURCE,
            SpyCustomerItemNumberTableMap::COL_UPDATED_BY => static::HEADER_UPDATED_BY,
            SpyCustomerItemNumberTableMap::COL_UPDATED_AT => static::HEADER_UPDATED,
            static::COL_ACTIONS => static::HEADER_ACTIONS,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function getOwnerTableHeaders(): array
    {
        if ($this->isOwnerLevelBusinessUnit()) {
            return [
                static::COL_COMPANY_NAME => static::HEADER_COMPANY,
                static::COL_BUSINESS_UNIT_NAME => static::HEADER_BUSINESS_UNIT,
            ];
        }

        if ($this->isOwnerLevelCustomer()) {
            return [
                static::COL_COMPANY_NAME => static::HEADER_COMPANY,
                static::COL_CUSTOMER => static::HEADER_CUSTOMER,
            ];
        }

        return [static::COL_COMPANY_NAME => static::HEADER_COMPANY];
    }

    /**
     * The search term is put into raw SQL by the Gui table, so these are real columns and never the aliases
     * of the selected expressions.
     *
     * @return array<string>
     */
    protected function getSearchableColumns(): array
    {
        $searchableColumns = [
            SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER,
            SpyProductTableMap::COL_SKU,
            SpyProductLocalizedAttributesTableMap::COL_NAME,
        ];

        if (!$this->isOwnerLevelCustomer()) {
            return $searchableColumns;
        }

        return array_merge($searchableColumns, [
            SpyCustomerTableMap::COL_FIRST_NAME,
            SpyCustomerTableMap::COL_LAST_NAME,
            SpyCustomerTableMap::COL_EMAIL,
        ]);
    }

    /**
     * @return array<string>
     */
    protected function getSortableColumns(): array
    {
        $sortableColumns = [static::COL_COMPANY_NAME];

        if ($this->isOwnerLevelBusinessUnit()) {
            $sortableColumns[] = static::COL_BUSINESS_UNIT_NAME;
        }

        return array_merge($sortableColumns, [
            SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER,
            static::COL_PRODUCT_SKU,
            SpyCustomerItemNumberTableMap::COL_IS_ACTIVE,
            SpyCustomerItemNumberTableMap::COL_SOURCE,
            SpyCustomerItemNumberTableMap::COL_UPDATED_BY,
            SpyCustomerItemNumberTableMap::COL_UPDATED_AT,
        ]);
    }

    protected function prepareQuery(): SpyCustomerItemNumberQuery
    {
        $this->customerItemNumberQuery
            ->joinSpyCompany()
            ->useSpyProductQuery()
                ->leftJoinSpyProductLocalizedAttributes()
                ->addJoinCondition(
                    static::JOIN_PRODUCT_LOCALIZED_ATTRIBUTES,
                    sprintf('%s = ?', SpyProductLocalizedAttributesTableMap::COL_FK_LOCALE),
                    $this->localeFacade->getCurrentLocale()->getIdLocale(),
                )
            ->endUse()
            ->withColumn(SpyCompanyTableMap::COL_NAME, static::COL_COMPANY_NAME)
            ->withColumn(SpyProductTableMap::COL_SKU, static::COL_PRODUCT_SKU)
            ->withColumn(SpyProductTableMap::COL_FK_PRODUCT_ABSTRACT, static::COL_ID_PRODUCT_ABSTRACT)
            ->withColumn(SpyProductLocalizedAttributesTableMap::COL_NAME, static::COL_PRODUCT_NAME);

        $this->addOwnerLevelToQuery();
        $this->addOwnerColumnsToQuery();
        $this->addConditionsToQuery();

        return $this->customerItemNumberQuery;
    }

    /**
     * A row of another owner level is not an item number of this installation: the facade narrows every read
     * to the configured level, so a list that showed those rows would offer an Edit the edit page then
     * answers with "not found".
     *
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepository::applyCustomerItemNumberOwnerLevelFilter()
     */
    protected function addOwnerLevelToQuery(): void
    {
        $this->customerItemNumberQuery
            ->filterByFkCompanyBusinessUnit(
                null,
                $this->isOwnerLevelBusinessUnit() ? Criteria::ISNOTNULL : Criteria::ISNULL,
            )
            ->filterByFkCustomer(
                null,
                $this->isOwnerLevelCustomer() ? Criteria::ISNOTNULL : Criteria::ISNULL,
            );
    }

    /**
     * `fk_company` is required, so the company join above is an inner join. The business unit and the customer
     * foreign keys are nullable, so these are left joins: a row whose owner is missing has to stay visible for
     * the operator to correct it, rather than drop out of the list.
     */
    protected function addOwnerColumnsToQuery(): void
    {
        if ($this->isOwnerLevelBusinessUnit()) {
            $this->customerItemNumberQuery
                ->joinSpyCompanyBusinessUnit(null, Criteria::LEFT_JOIN)
                ->withColumn(SpyCompanyBusinessUnitTableMap::COL_NAME, static::COL_BUSINESS_UNIT_NAME);
        }

        if (!$this->isOwnerLevelCustomer()) {
            return;
        }

        $this->customerItemNumberQuery
            ->joinSpyCustomer(null, Criteria::LEFT_JOIN)
            ->withColumn(SpyCustomerTableMap::COL_FIRST_NAME, static::COL_CUSTOMER_FIRST_NAME)
            ->withColumn(SpyCustomerTableMap::COL_LAST_NAME, static::COL_CUSTOMER_LAST_NAME)
            ->withColumn(SpyCustomerTableMap::COL_EMAIL, static::COL_CUSTOMER_EMAIL);
    }

    protected function addConditionsToQuery(): void
    {
        $companyIds = $this->customerItemNumberConditionsTransfer->getCompanyIds();

        if ($companyIds !== []) {
            $this->customerItemNumberQuery->filterByFkCompany($companyIds, Criteria::IN);
        }

        $businessUnitIds = $this->customerItemNumberConditionsTransfer->getBusinessUnitIds();

        if ($businessUnitIds !== []) {
            $this->customerItemNumberQuery->filterByFkCompanyBusinessUnit($businessUnitIds, Criteria::IN);
        }

        $sources = $this->customerItemNumberConditionsTransfer->getSources();

        if ($sources !== []) {
            $this->customerItemNumberQuery->filterBySource($sources, Criteria::IN);
        }

        $isActive = $this->customerItemNumberConditionsTransfer->getIsActive();

        if ($isActive === null) {
            return;
        }

        $this->customerItemNumberQuery->filterByIsActive($isActive);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function prepareData(TableConfiguration $config): array
    {
        // The query recognizes company-level rows as "not business unit and not customer", so an unknown owner level
        // would list them, while the facade reads nothing for that level and every Edit would answer "not found".
        if (!$this->isOwnerLevelSupported()) {
            return [];
        }

        $customerItemNumberRows = [];

        foreach ($this->runQuery($this->prepareQuery(), $config) as $customerItemNumberRow) {
            $customerItemNumberRows[] = $this->formatRow($customerItemNumberRow);
        }

        return $customerItemNumberRows;
    }

    /**
     * @param array<string, mixed> $customerItemNumberRow
     *
     * @return array<string, mixed>
     */
    protected function formatRow(array $customerItemNumberRow): array
    {
        return $this->formatOwnerColumns($customerItemNumberRow) + [
            SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER => $customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_ITEM_NUMBER],
            static::COL_PRODUCT_SKU => $this->customerItemNumberCellFormatter->formatProduct(
                (int)$customerItemNumberRow[static::COL_ID_PRODUCT_ABSTRACT],
                (int)$customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_FK_PRODUCT],
                (string)$customerItemNumberRow[static::COL_PRODUCT_SKU],
                (string)$customerItemNumberRow[static::COL_PRODUCT_NAME],
            ),
            SpyCustomerItemNumberTableMap::COL_IS_ACTIVE => $this->formatStatus(
                (bool)$customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_IS_ACTIVE],
            ),
            SpyCustomerItemNumberTableMap::COL_SOURCE => $this->formatSource(
                (string)$customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_SOURCE],
            ),
            SpyCustomerItemNumberTableMap::COL_UPDATED_BY => $this->customerItemNumberCellFormatter->formatValue(
                $customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_UPDATED_BY],
            ),
            SpyCustomerItemNumberTableMap::COL_UPDATED_AT => $this->utilDateTimeService->formatDateTime(
                $customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_UPDATED_AT],
            ),
            static::COL_ACTIONS => $this->buildActions(
                (int)$customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_ID_CUSTOMER_ITEM_NUMBER],
                (bool)$customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_IS_ACTIVE],
            ),
        ];
    }

    protected function buildActions(int $idCustomerItemNumber, bool $isActive): string
    {
        return implode(' ', [
            $this->generateEditButton(
                $this->buildActionUrl(static::URL_EDIT, $idCustomerItemNumber),
                static::BUTTON_EDIT,
            ),
            $this->buildStatusButton($idCustomerItemNumber, $isActive),
        ]);
    }

    /**
     * A status change is a POST behind a CSRF token, never a link: a link would let any page a Back Office user
     * opens flip the status of a row by its id.
     */
    protected function buildStatusButton(int $idCustomerItemNumber, bool $isActive): string
    {
        if (!$isActive) {
            return $this->generateFormButton(
                $this->buildActionUrl(static::URL_ACTIVATE, $idCustomerItemNumber),
                static::BUTTON_ACTIVATE,
                CustomerItemNumberStatusForm::class,
            );
        }

        return $this->generateFormButton(
            $this->buildActionUrl(static::URL_DEACTIVATE, $idCustomerItemNumber),
            static::BUTTON_DEACTIVATE,
            CustomerItemNumberStatusForm::class,
            [static::BUTTON_CLASS => static::BUTTON_CLASS_DEACTIVATE],
        );
    }

    protected function buildActionUrl(string $url, int $idCustomerItemNumber): string
    {
        return Url::generate($url, [static::PARAM_ID_CUSTOMER_ITEM_NUMBER => $idCustomerItemNumber])->build();
    }

    /**
     * @param array<string, mixed> $customerItemNumberRow
     *
     * @return array<string, string>
     */
    protected function formatOwnerColumns(array $customerItemNumberRow): array
    {
        $ownerColumns = [
            static::COL_COMPANY_NAME => $this->customerItemNumberCellFormatter->formatCompany(
                $customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_FK_COMPANY],
                $customerItemNumberRow[static::COL_COMPANY_NAME],
            ),
        ];

        if ($this->isOwnerLevelBusinessUnit()) {
            $ownerColumns[static::COL_BUSINESS_UNIT_NAME] = $this->customerItemNumberCellFormatter->formatBusinessUnit(
                $customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_FK_COMPANY_BUSINESS_UNIT],
                $customerItemNumberRow[static::COL_BUSINESS_UNIT_NAME],
            );
        }

        if ($this->isOwnerLevelCustomer()) {
            $ownerColumns[static::COL_CUSTOMER] = $this->customerItemNumberCellFormatter->formatCustomer(
                $customerItemNumberRow[SpyCustomerItemNumberTableMap::COL_FK_CUSTOMER],
                $customerItemNumberRow[static::COL_CUSTOMER_FIRST_NAME],
                $customerItemNumberRow[static::COL_CUSTOMER_LAST_NAME],
                $customerItemNumberRow[static::COL_CUSTOMER_EMAIL],
            );
        }

        return $ownerColumns;
    }

    protected function formatStatus(bool $isActive): string
    {
        return $this->generateLabel(
            $isActive ? CustomerItemNumberLabel::LABEL_ACTIVE : CustomerItemNumberLabel::LABEL_INACTIVE,
            $isActive ? static::LABEL_CLASS_ACTIVE : static::LABEL_CLASS_INACTIVE,
        );
    }

    /**
     * A project may add a source of its own, which gets no label here. Showing the stored value keeps that row
     * readable instead of leaving the column blank.
     */
    protected function formatSource(string $source): string
    {
        return $this->generateLabel(
            CustomerItemNumberLabel::SOURCE_LABELS[$source] ?? $source,
            static::LABEL_CLASS_SOURCE,
        );
    }

    protected function isOwnerLevelSupported(): bool
    {
        return in_array(
            $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel(),
            SharedProductExperienceManagementConfig::SUPPORTED_CUSTOMER_ITEM_NUMBER_OWNER_LEVELS,
            true,
        );
    }

    protected function isOwnerLevelBusinessUnit(): bool
    {
        return $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel()
            === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;
    }

    protected function isOwnerLevelCustomer(): bool
    {
        return $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel()
            === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER;
    }
}
