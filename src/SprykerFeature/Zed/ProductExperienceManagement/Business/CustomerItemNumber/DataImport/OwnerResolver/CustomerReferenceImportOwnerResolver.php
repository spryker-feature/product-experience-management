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

class CustomerReferenceImportOwnerResolver extends AbstractCachedImportOwnerResolver
{
    protected const string CACHE_KEY_PATTERN = '%s|%s';

    public function __construct(protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository)
    {
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException
     */
    public function resolveOwner(DataSetInterface $dataSet): CustomerItemNumberOwnerTransfer
    {
        $customerReference = (string)$dataSet[CustomerItemNumberDataSetInterface::COLUMN_OWNER];
        $companyKey = (string)$dataSet[CustomerItemNumberDataSetInterface::COLUMN_COMPANY_KEY];
        $cacheKey = sprintf(static::CACHE_KEY_PATTERN, $companyKey, $customerReference);
        $customerItemNumberOwnerTransfer = $this->findCachedOwner($cacheKey);

        if ($customerItemNumberOwnerTransfer !== null) {
            return $customerItemNumberOwnerTransfer;
        }

        $idCompany = $this->productExperienceManagementRepository->findIdCompanyByKey($companyKey);

        if ($idCompany === null) {
            throw new EntityNotFoundException(sprintf('Company with key "%s" not found.', $companyKey));
        }

        $idCustomer = $this->productExperienceManagementRepository->findIdCustomerByCustomerReference($customerReference);

        if ($idCustomer === null) {
            throw new EntityNotFoundException(sprintf('Customer with reference "%s" not found.', $customerReference));
        }

        return $this->cacheOwner($cacheKey, (new CustomerItemNumberOwnerTransfer())->setIdCompany($idCompany)->setIdCustomer($idCustomer));
    }
}
