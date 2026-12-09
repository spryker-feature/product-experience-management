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

class CompanyKeyImportOwnerResolver extends AbstractCachedImportOwnerResolver
{
    public function __construct(protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository)
    {
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException
     */
    public function resolveOwner(DataSetInterface $dataSet): CustomerItemNumberOwnerTransfer
    {
        $companyKey = (string)$dataSet[CustomerItemNumberDataSetInterface::COLUMN_OWNER];
        $customerItemNumberOwnerTransfer = $this->findCachedOwner($companyKey);

        if ($customerItemNumberOwnerTransfer !== null) {
            return $customerItemNumberOwnerTransfer;
        }

        $idCompany = $this->productExperienceManagementRepository->findIdCompanyByKey($companyKey);

        if ($idCompany === null) {
            throw new EntityNotFoundException(sprintf('Company with key "%s" not found.', $companyKey));
        }

        return $this->cacheOwner($companyKey, (new CustomerItemNumberOwnerTransfer())->setIdCompany($idCompany));
    }
}
