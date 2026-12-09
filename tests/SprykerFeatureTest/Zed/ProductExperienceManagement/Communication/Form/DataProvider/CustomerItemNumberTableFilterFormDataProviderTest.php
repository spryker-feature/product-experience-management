<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Form\DataProvider;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\CustomerItemNumberLabel;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider\CustomerItemNumberTableFilterFormDataProvider;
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
 * @group Form
 * @group DataProvider
 * @group CustomerItemNumberTableFilterFormDataProviderTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberTableFilterFormDataProviderTest extends Unit
{
    protected ProductExperienceManagementCommunicationTester $tester;

    /**
     * Inactive is the boolean `false`. A choice list that dropped it would leave the operator with no way to
     * ask for the inactive item numbers, and the filter would silently mean "all statuses".
     */
    public function testTheStatusChoicesOfferInactiveAsTheBooleanFalse(): void
    {
        // Arrange
        $customerItemNumberTableFilterFormDataProvider = $this->createDataProvider();

        // Act
        $statusChoices = $customerItemNumberTableFilterFormDataProvider
            ->getOptions(new Request())[CustomerItemNumberTableFilterFormDataProvider::OPTION_STATUS_CHOICES];

        // Assert
        $this->assertSame([
            CustomerItemNumberLabel::LABEL_ACTIVE => true,
            CustomerItemNumberLabel::LABEL_INACTIVE => false,
        ], $statusChoices);
    }

    /**
     * The choice list is keyed by label and holds the stored value, so the filter submits what the source
     * column of the table was rendered from.
     */
    public function testTheSourceChoicesOfferEveryLabelTheSourceColumnShows(): void
    {
        // Arrange
        $customerItemNumberTableFilterFormDataProvider = $this->createDataProvider();

        // Act
        $sourceChoices = $customerItemNumberTableFilterFormDataProvider
            ->getOptions(new Request())[CustomerItemNumberTableFilterFormDataProvider::OPTION_SOURCE_CHOICES];

        // Assert
        $this->assertSame([
            'Import' => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
            'Back Office' => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE,
            'Storefront' => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT,
        ], $sourceChoices);
    }

    /**
     * The company field is an autocomplete, so a submitted id is only a valid choice once it has been
     * resolved to its name here.
     */
    public function testTheCompanyChoicesNameTheCompaniesTheSubmittedFilterHolds(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $request = $this->createFilterRequest([
            CustomerItemNumberConditionsTransfer::COMPANY_IDS => [$companyTransfer->getIdCompanyOrFail()],
        ]);

        // Act
        $companyChoices = $this->createDataProvider()
            ->getOptions($request)[CustomerItemNumberTableFilterFormDataProvider::OPTION_COMPANY_CHOICES];

        // Assert
        $this->assertSame(
            [$companyTransfer->getNameOrFail() => $companyTransfer->getIdCompanyOrFail()],
            $companyChoices,
        );
    }

    /**
     * The ids are read from the query string, so without the cap the list would read as many rows per request
     * as a caller cares to append to the URL.
     */
    public function testTheCompanyChoicesDropTheIdsPastTheFilterIdLimit(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $companyIds = range(1000000, 1000000 + CustomerItemNumberTableFilterFormDataProvider::FILTER_ID_LIMIT - 1);
        $companyIds[] = $companyTransfer->getIdCompanyOrFail();

        // Act
        $companyChoices = $this->createDataProvider()
            ->getOptions($this->createFilterRequest([
                CustomerItemNumberConditionsTransfer::COMPANY_IDS => $companyIds,
            ]))[CustomerItemNumberTableFilterFormDataProvider::OPTION_COMPANY_CHOICES];

        // Assert
        $this->assertSame([], $companyChoices);
    }

    public function testTheBusinessUnitChoicesNameTheBusinessUnitsTheSubmittedFilterHolds(): void
    {
        // Arrange
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey(
            $this->tester->haveCompanyWithKey(),
        );
        $request = $this->createFilterRequest([
            CustomerItemNumberConditionsTransfer::BUSINESS_UNIT_IDS => [
                $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            ],
        ]);

        // Act
        $businessUnitChoices = $this->createDataProvider(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        )->getOptions($request)[CustomerItemNumberTableFilterFormDataProvider::OPTION_BUSINESS_UNIT_CHOICES];

        // Assert
        $this->assertSame(
            [
                $companyBusinessUnitTransfer->getNameOrFail() => $companyBusinessUnitTransfer
                    ->getIdCompanyBusinessUnitOrFail(),
            ],
            $businessUnitChoices,
        );
    }

    /**
     * An autocomplete ships the options the operator picked and nothing else, so an unfiltered list starts
     * with no company to choose from.
     */

    /**
     * Below the business unit owner level the form offers no business unit field, so a submitted id belongs
     * to no field and must not cost a read.
     */
    public function testTheBusinessUnitChoicesStayEmptyBelowTheBusinessUnitOwnerLevel(): void
    {
        // Arrange
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey(
            $this->tester->haveCompanyWithKey(),
        );
        $request = $this->createFilterRequest([
            CustomerItemNumberConditionsTransfer::BUSINESS_UNIT_IDS => [
                $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            ],
        ]);

        // Act
        $businessUnitChoices = $this->createDataProvider(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
        )->getOptions($request)[CustomerItemNumberTableFilterFormDataProvider::OPTION_BUSINESS_UNIT_CHOICES];

        // Assert
        $this->assertSame([], $businessUnitChoices);
    }

    public function testTheCompanyChoicesAreEmptyWhenNoCompanyWasSubmitted(): void
    {
        // Arrange
        $customerItemNumberTableFilterFormDataProvider = $this->createDataProvider();

        // Act
        $companyChoices = $customerItemNumberTableFilterFormDataProvider
            ->getOptions(new Request())[CustomerItemNumberTableFilterFormDataProvider::OPTION_COMPANY_CHOICES];

        // Assert
        $this->assertSame([], $companyChoices);
    }

    public function testTheOwnerLevelOptionCarriesTheConfiguredOwnerLevel(): void
    {
        // Arrange
        $customerItemNumberTableFilterFormDataProvider = $this->createDataProvider(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );

        // Act
        $ownerLevel = $customerItemNumberTableFilterFormDataProvider
            ->getOptions(new Request())[CustomerItemNumberTableFilterFormDataProvider::OPTION_OWNER_LEVEL];

        // Assert
        $this->assertSame(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
            $ownerLevel,
        );
    }

    public function testTheDataIsAnEmptyConditionsTransferSoTheListStartsUnfiltered(): void
    {
        // Arrange
        $customerItemNumberTableFilterFormDataProvider = $this->createDataProvider();

        // Act
        $customerItemNumberConditionsTransfer = $customerItemNumberTableFilterFormDataProvider->getData();

        // Assert
        $this->assertNull($customerItemNumberConditionsTransfer->getIsActive());
    }

    protected function createDataProvider(?string $ownerLevel = null): CustomerItemNumberTableFilterFormDataProvider
    {
        $productExperienceManagementConfigMock = $this->createMock(ProductExperienceManagementConfig::class);
        $productExperienceManagementConfigMock->method('getCustomerItemNumberOwnerLevel')->willReturn(
            $ownerLevel ?? SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
        );

        return new CustomerItemNumberTableFilterFormDataProvider(
            $productExperienceManagementConfigMock,
            $this->tester->getLocator()->company()->facade(),
            $this->tester->getLocator()->companyBusinessUnit()->facade(),
        );
    }

    /**
     * @param array<string, mixed> $submittedFilter
     */
    protected function createFilterRequest(array $submittedFilter): Request
    {
        return new Request([CustomerItemNumberTableFilterForm::BLOCK_PREFIX => $submittedFilter]);
    }
}
