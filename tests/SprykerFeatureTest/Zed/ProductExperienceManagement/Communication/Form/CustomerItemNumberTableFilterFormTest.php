<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Form;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Form
 * @group CustomerItemNumberTableFilterFormTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberTableFilterFormTest extends Unit
{
    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberTableFilterForm::PLACEHOLDER_STATUS
     */
    protected const string PLACEHOLDER_STATUS = 'All statuses';

    protected const string VALUE_NO_STATUS = '';

    protected const string SUBMITTED_VALUE_INACTIVE = '0';

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testTheStatusFieldOffersAllStatusesAndHoldsItWhenTheListIsOpenedUnfiltered(): void
    {
        // Arrange
        $customerItemNumberTableFilterForm = $this->createFilterForm(new Request());

        // Act
        $statusFieldView = $this->getStatusFieldView($customerItemNumberTableFilterForm);

        // Assert
        $this->assertSame(static::PLACEHOLDER_STATUS, $statusFieldView->vars['placeholder']);
        $this->assertSame(static::VALUE_NO_STATUS, $statusFieldView->vars['value']);
        $this->assertNull($customerItemNumberTableFilterForm->getData()->getIsActive());
    }

    public function testTheStatusStaysOnAllStatusesWhenOnlyAnotherFilterWasSubmitted(): void
    {
        // Arrange
        $request = $this->createFilterRequest([
            CustomerItemNumberConditionsTransfer::SOURCES => [
                SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT,
            ],
        ]);

        // Act
        $customerItemNumberTableFilterForm = $this->createFilterForm($request)->handleRequest($request);

        // Assert
        $statusFieldView = $this->getStatusFieldView($customerItemNumberTableFilterForm);
        $this->assertSame(static::VALUE_NO_STATUS, $statusFieldView->vars['value']);
        $this->assertNull($customerItemNumberTableFilterForm->getData()->getIsActive());
    }

    /**
     * Inactive is submitted as the string "0". A filter that reads an empty value as "no filter" drops it
     * and answers with all statuses instead, which is the default the operator just moved away from.
     */
    public function testTheSubmittedInactiveStatusIsNotReadAsAllStatuses(): void
    {
        // Arrange
        $request = $this->createFilterRequest([
            CustomerItemNumberConditionsTransfer::IS_ACTIVE => static::SUBMITTED_VALUE_INACTIVE,
        ]);

        // Act
        $customerItemNumberTableFilterForm = $this->createFilterForm($request)->handleRequest($request);

        // Assert
        $this->assertFalse($customerItemNumberTableFilterForm->getData()->getIsActive());
    }

    protected function createFilterForm(Request $request): FormInterface
    {
        return (new ProductExperienceManagementCommunicationFactory())
            ->createCustomerItemNumberTableFilterForm($request);
    }

    protected function getStatusFieldView(FormInterface $customerItemNumberTableFilterForm): FormView
    {
        return $customerItemNumberTableFilterForm
            ->createView()
            ->children[CustomerItemNumberConditionsTransfer::IS_ACTIVE];
    }

    /**
     * @param array<string, mixed> $submittedFilter
     */
    protected function createFilterRequest(array $submittedFilter): Request
    {
        return new Request([CustomerItemNumberTableFilterForm::BLOCK_PREFIX => $submittedFilter]);
    }
}
