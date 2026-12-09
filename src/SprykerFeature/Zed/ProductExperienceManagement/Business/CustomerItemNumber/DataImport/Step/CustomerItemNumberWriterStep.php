<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Step;

use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\DataImport\Business\Exception\DataImportException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\PublishAwareStep;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet\CustomerItemNumberDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Error\CustomerItemNumberImportErrorMessageBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\CustomerItemNumberImportWriterInterface;

class CustomerItemNumberWriterStep extends PublishAwareStep implements DataImportStepInterface
{
    protected const string ERROR_MESSAGE_PATTERN = 'Customer item number "%s" for owner "%s" and SKU "%s" was not saved: %s';

    public function __construct(
        protected CustomerItemNumberImportWriterInterface $customerItemNumberImportWriter,
        protected CustomerItemNumberImportErrorMessageBuilderInterface $customerItemNumberImportErrorMessageBuilder,
    ) {
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\DataImportException
     */
    public function execute(DataSetInterface $dataSet): void
    {
        $customerItemNumberTransfer = (new CustomerItemNumberTransfer())
            ->setIdCompany($dataSet[CustomerItemNumberDataSetInterface::KEY_ID_COMPANY])
            ->setIdCompanyBusinessUnit($dataSet[CustomerItemNumberDataSetInterface::KEY_ID_COMPANY_BUSINESS_UNIT])
            ->setIdCustomer($dataSet[CustomerItemNumberDataSetInterface::KEY_ID_CUSTOMER])
            ->setIdProductConcrete($dataSet[CustomerItemNumberDataSetInterface::KEY_ID_PRODUCT_CONCRETE])
            ->setItemNumber((string)$dataSet[CustomerItemNumberDataSetInterface::COLUMN_CUSTOMER_ITEM_NUMBER])
            ->setSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT)
            ->setIsActive(true)
            ->setUpdatedBy('');

        $customerItemNumberCollectionResponseTransfer = $this->customerItemNumberImportWriter->writeCustomerItemNumber($customerItemNumberTransfer);

        if ($customerItemNumberCollectionResponseTransfer->getErrors()->count() === 0) {
            $this->addCustomerItemNumberPublishEvents($customerItemNumberCollectionResponseTransfer);

            return;
        }

        throw new DataImportException(sprintf(
            static::ERROR_MESSAGE_PATTERN,
            $dataSet[CustomerItemNumberDataSetInterface::COLUMN_CUSTOMER_ITEM_NUMBER],
            $dataSet[CustomerItemNumberDataSetInterface::COLUMN_OWNER],
            $dataSet[CustomerItemNumberDataSetInterface::COLUMN_CONCRETE_SKU],
            $this->buildErrorText($customerItemNumberCollectionResponseTransfer),
        ));
    }

    protected function buildErrorText(CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer): string
    {
        $errorMessages = [];

        foreach ($customerItemNumberCollectionResponseTransfer->getErrors() as $errorTransfer) {
            $errorMessages[] = $this->customerItemNumberImportErrorMessageBuilder->buildErrorMessage($errorTransfer);
        }

        return implode(' ', $errorMessages);
    }

    protected function addCustomerItemNumberPublishEvents(CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer): void
    {
        foreach ($customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $this->addPublishEvents(
                ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_PUBLISH,
                $customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            );
        }
    }
}
