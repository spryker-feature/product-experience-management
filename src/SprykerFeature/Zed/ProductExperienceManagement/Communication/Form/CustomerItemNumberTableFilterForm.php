<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Form;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Spryker\Zed\Gui\Communication\Form\Type\Select2ComboBoxType;
use Spryker\Zed\Kernel\Communication\Form\AbstractType;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider\CustomerItemNumberTableFilterFormDataProvider;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class CustomerItemNumberTableFilterForm extends AbstractType
{
    public const string BLOCK_PREFIX = 'customerItemNumberTableFilter';

    protected const string LABEL_COMPANY = 'Company';

    protected const string PLACEHOLDER_COMPANY = 'All companies';

    protected const string LABEL_BUSINESS_UNIT = 'Business unit';

    protected const string PLACEHOLDER_BUSINESS_UNIT = 'All business units';

    protected const string LABEL_STATUS = 'Status';

    protected const string PLACEHOLDER_STATUS = 'All statuses';

    protected const string LABEL_SOURCE = 'Source';

    protected const string PLACEHOLDER_SOURCE = 'All sources';

    /**
     * @uses \Spryker\Zed\CompanyGui\Communication\Controller\SuggestController::indexAction()
     */
    protected const string ROUTE_COMPANY_SUGGEST = '/company-gui/suggest';

    /**
     * @uses \Spryker\Zed\CompanyBusinessUnitGui\Communication\Controller\SuggestController::allCompaniesAction()
     */
    protected const string ROUTE_COMPANY_BUSINESS_UNIT_SUGGEST = '/company-business-unit-gui/suggest/all-companies';

    protected const int AUTOCOMPLETE_MINIMUM_INPUT_LENGTH = 2;

    public function getBlockPrefix(): string
    {
        return static::BLOCK_PREFIX;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired([
            CustomerItemNumberTableFilterFormDataProvider::OPTION_OWNER_LEVEL,
            CustomerItemNumberTableFilterFormDataProvider::OPTION_COMPANY_CHOICES,
            CustomerItemNumberTableFilterFormDataProvider::OPTION_BUSINESS_UNIT_CHOICES,
            CustomerItemNumberTableFilterFormDataProvider::OPTION_STATUS_CHOICES,
            CustomerItemNumberTableFilterFormDataProvider::OPTION_SOURCE_CHOICES,
        ]);

        $resolver->setDefaults([
            'data_class' => CustomerItemNumberConditionsTransfer::class,
            'csrf_protection' => false,
            'required' => false,
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->setMethod(Request::METHOD_GET);

        $this->addCompanyField($builder, $options);

        if ($this->isOwnerLevelBusinessUnit($options)) {
            $this->addBusinessUnitField($builder, $options);
        }

        $this->addStatusField($builder, $options);
        $this->addSourceField($builder, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function isOwnerLevelBusinessUnit(array $options): bool
    {
        return $options[CustomerItemNumberTableFilterFormDataProvider::OPTION_OWNER_LEVEL]
            === SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addCompanyField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberConditionsTransfer::COMPANY_IDS, Select2ComboBoxType::class, [
            'label' => static::LABEL_COMPANY,
            'choices' => $options[CustomerItemNumberTableFilterFormDataProvider::OPTION_COMPANY_CHOICES],
            'required' => false,
            'multiple' => true,
            'expanded' => false,
            'attr' => [
                'data-minimum-input-length' => static::AUTOCOMPLETE_MINIMUM_INPUT_LENGTH,
                'data-autocomplete-url' => static::ROUTE_COMPANY_SUGGEST,
                'data-placeholder' => $this->translate(static::PLACEHOLDER_COMPANY),
                'data-clearable' => true,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addBusinessUnitField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberConditionsTransfer::BUSINESS_UNIT_IDS, Select2ComboBoxType::class, [
            'label' => static::LABEL_BUSINESS_UNIT,
            'choices' => $options[CustomerItemNumberTableFilterFormDataProvider::OPTION_BUSINESS_UNIT_CHOICES],
            'required' => false,
            'multiple' => true,
            'expanded' => false,
            'attr' => [
                'data-minimum-input-length' => static::AUTOCOMPLETE_MINIMUM_INPUT_LENGTH,
                'data-autocomplete-url' => static::ROUTE_COMPANY_BUSINESS_UNIT_SUGGEST,
                'data-placeholder' => $this->translate(static::PLACEHOLDER_BUSINESS_UNIT),
                'data-clearable' => true,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addStatusField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberConditionsTransfer::IS_ACTIVE, ChoiceType::class, [
            'label' => static::LABEL_STATUS,
            'placeholder' => static::PLACEHOLDER_STATUS,
            'choices' => $options[CustomerItemNumberTableFilterFormDataProvider::OPTION_STATUS_CHOICES],
            'required' => false,
            'multiple' => false,
            'expanded' => false,
            'attr' => [
                'class' => 'spryker-form-select2combobox',
                'data-clearable' => true,
                'data-disable-search' => true,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addSourceField(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(CustomerItemNumberConditionsTransfer::SOURCES, ChoiceType::class, [
            'label' => static::LABEL_SOURCE,
            'choices' => $options[CustomerItemNumberTableFilterFormDataProvider::OPTION_SOURCE_CHOICES],
            'required' => false,
            'multiple' => true,
            'expanded' => false,
            'attr' => [
                'class' => 'spryker-form-select2combobox',
                'data-placeholder' => $this->translate(static::PLACEHOLDER_SOURCE),
                'data-clearable' => true,
                'data-disable-search' => true,
            ],
        ]);
    }

    /**
     * A data attribute is printed as it stands, so a placeholder carried by one is translated here and not
     * by the template.
     */
    protected function translate(string $key): string
    {
        return $this->getFactory()->getTranslatorFacade()->trans($key);
    }
}
