<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Step;

use Spryker\Zed\DataImport\Business\Exception\DataImportException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet\CustomerItemNumberDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class OwnerKeyToIdStep implements DataImportStepInterface
{
    /**
     * @param array<string, \SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver\CustomerItemNumberImportOwnerResolverInterface> $customerItemNumberImportOwnerResolvers Indexed by owner level.
     */
    public function __construct(
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected array $customerItemNumberImportOwnerResolvers,
    ) {
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\DataImportException
     */
    public function execute(DataSetInterface $dataSet): void
    {
        $ownerLevel = $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel();
        $customerItemNumberImportOwnerResolver = $this->customerItemNumberImportOwnerResolvers[$ownerLevel] ?? null;

        if ($customerItemNumberImportOwnerResolver === null) {
            throw new DataImportException(sprintf('The customer item number owner level "%s" is not supported.', $ownerLevel));
        }

        $customerItemNumberOwnerTransfer = $customerItemNumberImportOwnerResolver->resolveOwner($dataSet);

        $dataSet[CustomerItemNumberDataSetInterface::KEY_ID_COMPANY] = $customerItemNumberOwnerTransfer->getIdCompany();
        $dataSet[CustomerItemNumberDataSetInterface::KEY_ID_COMPANY_BUSINESS_UNIT] = $customerItemNumberOwnerTransfer->getIdCompanyBusinessUnit();
        $dataSet[CustomerItemNumberDataSetInterface::KEY_ID_CUSTOMER] = $customerItemNumberOwnerTransfer->getIdCustomer();
    }
}
