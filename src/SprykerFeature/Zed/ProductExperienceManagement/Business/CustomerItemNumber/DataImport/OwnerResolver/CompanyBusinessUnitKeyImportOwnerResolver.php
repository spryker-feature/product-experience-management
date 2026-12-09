<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet\CustomerItemNumberDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;

class CompanyBusinessUnitKeyImportOwnerResolver extends AbstractCachedImportOwnerResolver
{
    public function __construct(protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository)
    {
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException
     */
    public function resolveOwner(DataSetInterface $dataSet): CustomerItemNumberOwnerTransfer
    {
        $companyBusinessUnitKey = (string)$dataSet[CustomerItemNumberDataSetInterface::COLUMN_OWNER];
        $customerItemNumberOwnerTransfer = $this->findCachedOwner($companyBusinessUnitKey);

        if ($customerItemNumberOwnerTransfer !== null) {
            return $customerItemNumberOwnerTransfer;
        }

        $customerItemNumberOwnerTransfer = $this->productExperienceManagementRepository->findCustomerItemNumberOwnerByCompanyBusinessUnitKey($companyBusinessUnitKey);

        if ($customerItemNumberOwnerTransfer === null) {
            throw new EntityNotFoundException(sprintf('Company business unit with key "%s" not found.', $companyBusinessUnitKey));
        }

        return $this->cacheOwner($companyBusinessUnitKey, $customerItemNumberOwnerTransfer);
    }
}
