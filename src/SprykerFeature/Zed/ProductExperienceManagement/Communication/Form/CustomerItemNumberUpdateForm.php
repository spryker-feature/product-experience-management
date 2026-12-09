<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Form;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider\CustomerItemNumberFormDataProvider;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class CustomerItemNumberUpdateForm extends CustomerItemNumberForm
{
    /**
     * The edit page offers the two fields a stored row can still change. The owner and the product are its
     * unique key and the update path of `saveCustomerItemNumberCollection()` ignores them, so a field for either would promise
     * a change that is silently dropped. The edit page shows them as text instead, and moving a number to
     * another owner means deactivating it and creating a new one. There is also no next row to add, so the
     * create page keeps "Save and add another" to itself.
     *
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addItemNumberField($builder);
        $this->addStatusField($builder, $options);
    }

    /**
     * The owner fields, the product field and their choice lists are gone from this form, so requiring their
     * options would make the page build four lists it does not render.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired([CustomerItemNumberFormDataProvider::OPTION_STATUS_CHOICES]);

        $resolver->setDefaults(['data_class' => CustomerItemNumberTransfer::class]);
    }
}
