<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Form;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\Gui\Communication\Form\Type\Select2ComboBoxType;
use Spryker\Zed\Kernel\Communication\Form\AbstractType;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\SuggestController;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider\CustomerItemNumberFormDataProvider;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class CustomerItemNumberForm extends AbstractType
{
    public const string BLOCK_PREFIX = 'customerItemNumber';

    /**
     * Public because the create page renders this button next to Save, and the controller asks which of the
     * two was clicked to know where to send the operator next.
     */
    public const string BUTTON_SAVE_AND_ADD_ANOTHER = 'saveAndAddAnother';

    public const string LABEL_COMPANY = 'Company';

    public const string LABEL_BUSINESS_UNIT = 'Business unit';

    public const string LABEL_CUSTOMER = 'Customer';

    protected const string LABEL_ITEM_NUMBER = 'Customer item number';

    public const string LABEL_PRODUCT = 'Product';

    protected const string LABEL_STATUS = 'Status';

    protected const string LABEL_SAVE_AND_ADD_ANOTHER = 'Save and add another';

    protected const string CLASS_SAVE_AND_ADD_ANOTHER = 'btn btn-outline spacing-right';

    protected const string PLACEHOLDER_COMPANY = 'Select a company';

    protected const string PLACEHOLDER_BUSINESS_UNIT = 'Select a business unit';

    protected const string PLACEHOLDER_CUSTOMER = 'Select a customer';

    protected const string PLACEHOLDER_PRODUCT = 'Search by product name or SKU';

    protected const string ERROR_COMPANY_REQUIRED = 'Select a company.';

    protected const string ERROR_BUSINESS_UNIT_REQUIRED = 'Select a business unit.';

    protected const string ERROR_CUSTOMER_REQUIRED = 'Select a customer.';

    protected const string ERROR_ITEM_NUMBER_REQUIRED = 'Enter an item number.';

    protected const string ERROR_PRODUCT_REQUIRED = 'Select a product.';

    protected const string QA_COMPANY = 'customer-item-number-company';

    protected const string QA_BUSINESS_UNIT = 'customer-item-number-business-unit';

    protected const string QA_CUSTOMER = 'customer-item-number-customer';

    protected const string QA_ITEM_NUMBER = 'customer-item-number-item-number';

    protected const string QA_PRODUCT = 'customer-item-number-product';

    protected const string QA_STATUS = 'customer-item-number-status';

    protected const string ATTRIBUTE_QA = 'data-qa';

    /**
     * The business unit and the customer narrow their suggestions by the company, so the select2 of the
     * dependent field has to find the company field. It is addressed by the parameter name it carries and
     * not by an id: the form theme prints the id of the field name first and ignores an id given in `attr`.
     */
    protected const string FORMAT_DEPENDENT_FIELD_SELECTOR = '[data-dependent-name="%s"]';

    /**
     * @uses \Spryker\Zed\CompanyGui\Communication\Controller\SuggestController::indexAction()
     */
    protected const string ROUTE_COMPANY_SUGGEST = '/company-gui/suggest';

    /**
     * @uses \Spryker\Zed\CompanyBusinessUnitGui\Communication\Controller\SuggestController::indexAction()
     */
    protected const string ROUTE_BUSINESS_UNIT_SUGGEST = '/company-business-unit-gui/suggest';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\SuggestController::companyCustomerAction()
     */
    protected const string ROUTE_CUSTOMER_SUGGEST = '/product-experience-management/suggest/company-customer';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\SuggestController::productConcreteAction()
     */
    protected const string ROUTE_PRODUCT_SUGGEST = '/product-experience-management/suggest/product-concrete';

    /**
     * Taken from the controller that answers the suggestion, so the name the form sends cannot drift from the
     * name that controller reads.
     *
     * @uses \Spryker\Zed\CompanyBusinessUnitGui\Communication\Controller\SuggestController::PARAM_ID_COMPANY
     */
    protected const string PARAM_ID_COMPANY = SuggestController::PARAM_ID_COMPANY;

    /**
     * Taken from the controller that enforces it server-side, so the length the browser applies cannot drift
     * from the length the suggestion endpoint requires.
     *
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\SuggestController::MINIMUM_TERM_LENGTH
     */
    protected const int AUTOCOMPLETE_MINIMUM_INPUT_LENGTH = SuggestController::MINIMUM_TERM_LENGTH;

    public function getBlockPrefix(): string
    {
        return static::BLOCK_PREFIX;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired([
            CustomerItemNumberFormDataProvider::OPTION_OWNER_LEVEL,
            CustomerItemNumberFormDataProvider::OPTION_COMPANY_CHOICES,
            CustomerItemNumberFormDataProvider::OPTION_BUSINESS_UNIT_CHOICES,
            CustomerItemNumberFormDataProvider::OPTION_CUSTOMER_CHOICES,
            CustomerItemNumberFormDataProvider::OPTION_PRODUCT_CHOICES,
            CustomerItemNumberFormDataProvider::OPTION_STATUS_CHOICES,
        ]);

        $resolver->setDefaults(['data_class' => CustomerItemNumberTransfer::class]);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addOwnerFields($builder, $options);
        $this->addItemNumberField($builder);
        $this->addProductField($builder, $options);
        $this->addStatusField($builder, $options);
        $this->addSaveAndAddAnotherButton($builder);
    }

    /**
     * Only the create page offers it: an edit changes one stored record, so there is no next one to add.
     */
    protected function addSaveAndAddAnotherButton(FormBuilderInterface $builder): void
    {
        $builder->add(static::BUTTON_SAVE_AND_ADD_ANOTHER, SubmitType::class, [
            'label' => static::LABEL_SAVE_AND_ADD_ANOTHER,
            'attr' => ['class' => static::CLASS_SAVE_AND_ADD_ANOTHER],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addOwnerFields(FormBuilderInterface $builder, array $options): void
    {
        $this->addCompanyField($builder, $options);

        if ($this->isOwnerLevelBusinessUnit($options)) {
            $this->addBusinessUnitField($builder, $options);
        }

        if ($this->isOwnerLevelCustomer($options)) {
            $this->addCustomerField($builder, $options);
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function isOwnerLevelBusinessUnit(array $options): bool
    {
        return $options[CustomerItemNumberFormDataProvider::OPTION_OWNER_LEVEL]
            === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function isOwnerLevelCustomer(array $options): bool
    {
        return $options[CustomerItemNumberFormDataProvider::OPTION_OWNER_LEVEL]
            === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addCompanyField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberTransfer::ID_COMPANY, Select2ComboBoxType::class, [
            'label' => static::LABEL_COMPANY,
            'choices' => $options[CustomerItemNumberFormDataProvider::OPTION_COMPANY_CHOICES],
            'required' => true,
            'multiple' => false,
            'expanded' => false,
            'constraints' => [new NotBlank(['message' => static::ERROR_COMPANY_REQUIRED])],
            'attr' => [
                'data-minimum-input-length' => static::AUTOCOMPLETE_MINIMUM_INPUT_LENGTH,
                'data-autocomplete-url' => static::ROUTE_COMPANY_SUGGEST,
                'data-placeholder' => $this->translate(static::PLACEHOLDER_COMPANY),
                'data-dependent-name' => static::PARAM_ID_COMPANY,
                static::ATTRIBUTE_QA => static::QA_COMPANY,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addBusinessUnitField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT, Select2ComboBoxType::class, [
            'label' => static::LABEL_BUSINESS_UNIT,
            'choices' => $options[CustomerItemNumberFormDataProvider::OPTION_BUSINESS_UNIT_CHOICES],
            'required' => true,
            'multiple' => false,
            'expanded' => false,
            'constraints' => [new NotBlank(['message' => static::ERROR_BUSINESS_UNIT_REQUIRED])],
            'attr' => $this->getCompanyDependentAttributes(
                static::ROUTE_BUSINESS_UNIT_SUGGEST,
                static::PLACEHOLDER_BUSINESS_UNIT,
                static::QA_BUSINESS_UNIT,
            ),
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addCustomerField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberTransfer::ID_CUSTOMER, Select2ComboBoxType::class, [
            'label' => static::LABEL_CUSTOMER,
            'choices' => $options[CustomerItemNumberFormDataProvider::OPTION_CUSTOMER_CHOICES],
            'required' => true,
            'multiple' => false,
            'expanded' => false,
            'constraints' => [new NotBlank(['message' => static::ERROR_CUSTOMER_REQUIRED])],
            'attr' => $this->getCompanyDependentAttributes(
                static::ROUTE_CUSTOMER_SUGGEST,
                static::PLACEHOLDER_CUSTOMER,
                static::QA_CUSTOMER,
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getCompanyDependentAttributes(
        string $autocompleteRoute,
        string $placeholder,
        string $qaName
    ): array {
        return [
            'data-minimum-input-length' => static::AUTOCOMPLETE_MINIMUM_INPUT_LENGTH,
            'data-autocomplete-url' => $autocompleteRoute,
            'data-placeholder' => $this->translate($placeholder),
            'data-depends-on-field' => $this->getCompanyFieldSelector(),
            'data-dependent-disable-when-empty' => true,
            'data-dependent-reset-on-change' => true,
            static::ATTRIBUTE_QA => $qaName,
        ];
    }

    protected function getCompanyFieldSelector(): string
    {
        return sprintf(static::FORMAT_DEPENDENT_FIELD_SELECTOR, static::PARAM_ID_COMPANY);
    }

    protected function addItemNumberField(FormBuilderInterface $builder): void
    {
        $builder->add(CustomerItemNumberTransfer::ITEM_NUMBER, TextType::class, [
            'label' => static::LABEL_ITEM_NUMBER,
            'required' => true,
            'constraints' => [new NotBlank(['message' => static::ERROR_ITEM_NUMBER_REQUIRED])],
            'attr' => [static::ATTRIBUTE_QA => static::QA_ITEM_NUMBER],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addProductField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberTransfer::SKU, Select2ComboBoxType::class, [
            'label' => static::LABEL_PRODUCT,
            'choices' => $options[CustomerItemNumberFormDataProvider::OPTION_PRODUCT_CHOICES],
            'required' => true,
            'multiple' => false,
            'expanded' => false,
            'constraints' => [new NotBlank(['message' => static::ERROR_PRODUCT_REQUIRED])],
            'attr' => [
                'data-minimum-input-length' => static::AUTOCOMPLETE_MINIMUM_INPUT_LENGTH,
                'data-autocomplete-url' => static::ROUTE_PRODUCT_SUGGEST,
                'data-placeholder' => $this->translate(static::PLACEHOLDER_PRODUCT),
                static::ATTRIBUTE_QA => static::QA_PRODUCT,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addStatusField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberTransfer::IS_ACTIVE, ChoiceType::class, [
            'label' => static::LABEL_STATUS,
            'choices' => $options[CustomerItemNumberFormDataProvider::OPTION_STATUS_CHOICES],
            'required' => true,
            'multiple' => false,
            'expanded' => false,
            'attr' => [
                'class' => 'spryker-form-select2combobox',
                'data-disable-search' => true,
                static::ATTRIBUTE_QA => static::QA_STATUS,
            ],
        ]);
    }

    protected function translate(string $key): string
    {
        return $this->getFactory()->getTranslatorFacade()->trans($key);
    }
}
