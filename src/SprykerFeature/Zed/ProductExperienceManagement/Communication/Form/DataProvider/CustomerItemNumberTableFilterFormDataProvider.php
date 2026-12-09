<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider;

use Generated\Shared\Transfer\CompanyBusinessUnitCriteriaFilterTransfer;
use Generated\Shared\Transfer\CompanyCriteriaFilterTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Spryker\Zed\Company\Business\CompanyFacadeInterface;
use Spryker\Zed\CompanyBusinessUnit\Business\CompanyBusinessUnitFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\CustomerItemNumberLabel;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;
use Symfony\Component\HttpFoundation\Request;

class CustomerItemNumberTableFilterFormDataProvider
{
    public const string OPTION_OWNER_LEVEL = 'owner_level';

    public const string OPTION_COMPANY_CHOICES = 'company_choices';

    public const string OPTION_BUSINESS_UNIT_CHOICES = 'business_unit_choices';

    public const string OPTION_STATUS_CHOICES = 'status_choices';

    public const string OPTION_SOURCE_CHOICES = 'source_choices';

    // The ids come from the query string, and every one of them costs a read on every request of the table.
    public const int FILTER_ID_LIMIT = 100;

    public function __construct(
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected CompanyFacadeInterface $companyFacade,
        protected CompanyBusinessUnitFacadeInterface $companyBusinessUnitFacade,
    ) {
    }

    public function getData(): CustomerItemNumberConditionsTransfer
    {
        return new CustomerItemNumberConditionsTransfer();
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(Request $request): array
    {
        $submittedFilter = $request->query->all(CustomerItemNumberTableFilterForm::BLOCK_PREFIX);
        $ownerLevel = $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel();

        $options = [
            static::OPTION_OWNER_LEVEL => $ownerLevel,
            static::OPTION_COMPANY_CHOICES => $this->getCompanyChoices(
                $this->extractIds($submittedFilter, CustomerItemNumberConditionsTransfer::COMPANY_IDS),
            ),
            static::OPTION_BUSINESS_UNIT_CHOICES => [],
            static::OPTION_STATUS_CHOICES => $this->getStatusChoices(),
            static::OPTION_SOURCE_CHOICES => $this->getSourceChoices(),
        ];

        if ($ownerLevel !== SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT) {
            return $options;
        }

        $options[static::OPTION_BUSINESS_UNIT_CHOICES] = $this->getBusinessUnitChoices(
            $this->extractIds($submittedFilter, CustomerItemNumberConditionsTransfer::BUSINESS_UNIT_IDS),
        );

        return $options;
    }

    /**
     * @param list<int> $companyIds
     *
     * @return array<string, int>
     */
    protected function getCompanyChoices(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        $companyCollectionTransfer = $this->companyFacade->getCompanyCollection(
            (new CompanyCriteriaFilterTransfer())->setCompanyIds($companyIds),
        );

        $companyChoices = [];

        foreach ($companyCollectionTransfer->getCompanies() as $companyTransfer) {
            $companyChoices[$companyTransfer->getNameOrFail()] = $companyTransfer->getIdCompanyOrFail();
        }

        return $companyChoices;
    }

    /**
     * @param list<int> $businessUnitIds
     *
     * @return array<string, int>
     */
    protected function getBusinessUnitChoices(array $businessUnitIds): array
    {
        if ($businessUnitIds === []) {
            return [];
        }

        $companyBusinessUnitCollectionTransfer = $this->companyBusinessUnitFacade->getCompanyBusinessUnitCollection(
            (new CompanyBusinessUnitCriteriaFilterTransfer())->setCompanyBusinessUnitIds($businessUnitIds),
        );

        $businessUnitChoices = [];

        foreach ($companyBusinessUnitCollectionTransfer->getCompanyBusinessUnits() as $companyBusinessUnitTransfer) {
            $businessUnitChoices[$companyBusinessUnitTransfer->getNameOrFail()]
                = $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail();
        }

        return $businessUnitChoices;
    }

    /**
     * @return array<string, bool>
     */
    protected function getStatusChoices(): array
    {
        return CustomerItemNumberLabel::STATUS_CHOICES;
    }

    /**
     * @return array<string, string>
     */
    protected function getSourceChoices(): array
    {
        $sourceChoices = [];

        foreach (CustomerItemNumberLabel::SOURCE_LABELS as $source => $label) {
            $sourceChoices[$label] = $source;
        }

        return $sourceChoices;
    }

    /**
     * @param array<mixed> $submittedFilter
     *
     * @return list<int>
     */
    protected function extractIds(array $submittedFilter, string $fieldName): array
    {
        if (!isset($submittedFilter[$fieldName]) || !is_array($submittedFilter[$fieldName])) {
            return [];
        }

        $ids = [];

        foreach ($submittedFilter[$fieldName] as $id) {
            if (is_numeric($id)) {
                $ids[] = (int)$id;
            }
        }

        return array_slice(array_values(array_unique($ids)), 0, static::FILTER_ID_LIMIT);
    }
}
