<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Form;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;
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
 * @group CustomerItemNumberFormTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberFormTest extends Unit
{
    protected const string FIELD_CSRF_TOKEN = '_token';

    protected const string VALUE_ACTIVE = '1';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm::FORMAT_DEPENDENT_FIELD_SELECTOR
     */
    protected const string SELECTOR_FIELD_COMPANY = '[data-dependent-name="idCompany"]';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm::PARAM_ID_COMPANY
     */
    protected const string PARAM_ID_COMPANY = 'idCompany';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm::ROUTE_PRODUCT_SUGGEST
     */
    protected const string ROUTE_PRODUCT_SUGGEST = '/product-experience-management/suggest/product-concrete';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm::ROUTE_CUSTOMER_SUGGEST
     */
    protected const string ROUTE_CUSTOMER_SUGGEST = '/product-experience-management/suggest/company-customer';

    protected const int ID_COMPANY = 1;

    protected const string SKU = 'ACME-SKU-1';

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testTheFormAsksForTheCompanyTheItemNumberTheProductAndTheStatus(): void
    {
        // Act
        $fieldNames = $this->getFieldNames();

        // Assert
        $this->assertSame([
            CustomerItemNumberTransfer::ID_COMPANY,
            CustomerItemNumberTransfer::ITEM_NUMBER,
            CustomerItemNumberTransfer::SKU,
            CustomerItemNumberTransfer::IS_ACTIVE,
        ], $fieldNames);
    }

    public function testTheFormAddsTheBusinessUnitFieldAtBusinessUnitOwnerLevel(): void
    {
        // Act
        $fieldNames = $this->getFieldNames(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );

        // Assert
        $this->assertContains(CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT, $fieldNames);
        $this->assertNotContains(CustomerItemNumberTransfer::ID_CUSTOMER, $fieldNames);
    }

    public function testTheFormAddsTheCustomerFieldAtCustomerOwnerLevel(): void
    {
        // Act
        $fieldNames = $this->getFieldNames(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        );

        // Assert
        $this->assertContains(CustomerItemNumberTransfer::ID_CUSTOMER, $fieldNames);
        $this->assertNotContains(CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT, $fieldNames);
    }

    public function testAnewFormStartsOnTheActiveStatus(): void
    {
        // Act
        $statusFieldView = $this->getFieldView(CustomerItemNumberTransfer::IS_ACTIVE);

        // Assert
        $this->assertSame(static::VALUE_ACTIVE, $statusFieldView->vars['value']);
    }

    /**
     * The product is a concrete one that the operator finds by name or SKU, which is what the suggest
     * endpoint of the module answers.
     */
    public function testTheProductFieldLooksUpAConcreteProductThroughTheProductSuggestEndpoint(): void
    {
        // Act
        $productFieldView = $this->getFieldView(CustomerItemNumberTransfer::SKU);

        // Assert
        $this->assertSame(static::ROUTE_PRODUCT_SUGGEST, $productFieldView->vars['attr']['data-autocomplete-url']);
    }

    /**
     * A business unit of another company is not a valid owner, so the field has to carry the selected company
     * into its suggest call and empty itself when that company changes.
     */
    public function testTheBusinessUnitFieldNarrowsItsSuggestionsByTheSelectedCompany(): void
    {
        // Arrange
        $ownerLevel = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;

        // Act
        $businessUnitFieldView = $this->getFieldView(
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT,
            $ownerLevel,
        );
        $companyFieldView = $this->getFieldView(CustomerItemNumberTransfer::ID_COMPANY, $ownerLevel);

        // Assert
        $this->assertSame(
            static::SELECTOR_FIELD_COMPANY,
            $businessUnitFieldView->vars['attr']['data-depends-on-field'],
        );
        $this->assertSame(static::PARAM_ID_COMPANY, $companyFieldView->vars['attr']['data-dependent-name']);
        $this->assertTrue($businessUnitFieldView->vars['attr']['data-dependent-reset-on-change']);
    }

    public function testTheCustomerFieldNarrowsItsSuggestionsByTheSelectedCompany(): void
    {
        // Act
        $customerFieldView = $this->getFieldView(
            CustomerItemNumberTransfer::ID_CUSTOMER,
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        );

        // Assert
        $this->assertSame(static::ROUTE_CUSTOMER_SUGGEST, $customerFieldView->vars['attr']['data-autocomplete-url']);
        $this->assertSame(
            static::SELECTOR_FIELD_COMPANY,
            $customerFieldView->vars['attr']['data-depends-on-field'],
        );
    }

    /**
     * The owner and the product are the unique key of a stored row, and the update ignores them. Offering
     * them as editable would promise a change that is silently dropped.
     */
    public function testTheEditFormDoesNotOfferToChangeTheOwnerOrTheProduct(): void
    {
        // Arrange
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())
            ->setIdCompany(static::ID_COMPANY)
            ->setSku(static::SKU);

        // Act
        $fieldNames = array_keys($this->createFormView(null, $customerItemNumberTransfer)->children);

        // Assert
        $this->assertNotContains(CustomerItemNumberTransfer::ID_COMPANY, $fieldNames);
        $this->assertNotContains(CustomerItemNumberTransfer::SKU, $fieldNames);
    }

    public function testTheEditFormLeavesTheItemNumberAndTheStatusEditable(): void
    {
        // Arrange
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())->setIdCompany(static::ID_COMPANY);

        // Act
        $fieldNames = array_keys($this->createFormView(null, $customerItemNumberTransfer)->children);

        // Assert
        $this->assertContains(CustomerItemNumberTransfer::ITEM_NUMBER, $fieldNames);
        $this->assertContains(CustomerItemNumberTransfer::IS_ACTIVE, $fieldNames);
    }

    /**
     * AC12 gives the create page a second submit, so a run of numbers is entered without returning to the
     * list between them.
     */
    public function testTheCreateFormOffersSaveAndAddAnother(): void
    {
        // Act
        $fieldNames = array_keys($this->createFormView()->children);

        // Assert
        $this->assertContains(CustomerItemNumberForm::BUTTON_SAVE_AND_ADD_ANOTHER, $fieldNames);
    }

    /**
     * An edit changes one stored record, so there is no next one to add and AC12 leaves the edit page with
     * Save and Cancel.
     */
    public function testTheEditFormDoesNotOfferSaveAndAddAnother(): void
    {
        // Arrange
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())->setIdCompany(static::ID_COMPANY);

        // Act
        $fieldNames = array_keys($this->createFormView(null, $customerItemNumberTransfer)->children);

        // Assert
        $this->assertNotContains(CustomerItemNumberForm::BUTTON_SAVE_AND_ADD_ANOTHER, $fieldNames);
    }

    /**
     * The CSRF token and the submit button are children of the form like any field, so they are dropped
     * here: this answers what the form asks the operator for.
     *
     * @return list<string>
     */
    protected function getFieldNames(?string $ownerLevel = null): array
    {
        $fieldNames = array_keys($this->createFormView($ownerLevel)->children);
        $nonFieldNames = [static::FIELD_CSRF_TOKEN, CustomerItemNumberForm::BUTTON_SAVE_AND_ADD_ANOTHER];

        return array_values(array_filter(
            $fieldNames,
            static fn (string $fieldName): bool => !in_array($fieldName, $nonFieldNames, true),
        ));
    }

    protected function getFieldView(string $fieldName, ?string $ownerLevel = null): FormView
    {
        return $this->createFormView($ownerLevel)->children[$fieldName];
    }

    protected function createFormView(
        ?string $ownerLevel = null,
        ?CustomerItemNumberTransfer $customerItemNumberTransfer = null,
    ): FormView {
        $productExperienceManagementConfigMock = $this->createMock(ProductExperienceManagementConfig::class);
        $productExperienceManagementConfigMock->method('getCustomerItemNumberOwnerLevel')->willReturn(
            $ownerLevel ?? SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY,
        );

        $productExperienceManagementCommunicationFactory = new ProductExperienceManagementCommunicationFactory();
        $productExperienceManagementCommunicationFactory->setConfig($productExperienceManagementConfigMock);

        if ($customerItemNumberTransfer !== null) {
            return $productExperienceManagementCommunicationFactory
                ->createCustomerItemNumberEditForm($customerItemNumberTransfer)
                ->createView();
        }

        return $productExperienceManagementCommunicationFactory
            ->createCustomerItemNumberForm(new Request())
            ->createView();
    }
}
