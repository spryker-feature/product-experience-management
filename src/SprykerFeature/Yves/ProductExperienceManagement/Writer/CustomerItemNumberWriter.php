<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Writer;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberWriter implements CustomerItemNumberWriterInterface
{
    protected const string ENTITY_IDENTIFIER_FIRST_ITEM = '0';

    public function __construct(
        protected readonly CompanyUserClientInterface $companyUserClient,
        protected readonly ProductExperienceManagementClientInterface $productExperienceManagementClient,
    ) {
    }

    public function saveCustomerItemNumber(int $idProductConcrete, string $itemNumber): CustomerItemNumberCollectionResponseTransfer
    {
        $idCompanyUser = $this->companyUserClient->findCompanyUser()?->getIdCompanyUser();

        if ($idCompanyUser === null) {
            return (new CustomerItemNumberCollectionResponseTransfer())->addError(
                (new ErrorTransfer())
                    ->setEntityIdentifier(static::ENTITY_IDENTIFIER_FIRST_ITEM)
                    ->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND),
            );
        }

        return $this->productExperienceManagementClient->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())
                ->setIdCompanyUser($idCompanyUser)
                ->setIsTransactional(true)
                ->addCustomerItemNumber(
                    (new CustomerItemNumberTransfer())
                        ->setIdProductConcrete($idProductConcrete)
                        ->setItemNumber($itemNumber)
                        ->setIsActive(true),
                ),
        );
    }

    public function deleteCustomerItemNumber(int $idProductConcrete): CustomerItemNumberCollectionResponseTransfer
    {
        $idCompanyUser = $this->companyUserClient->findCompanyUser()?->getIdCompanyUser();

        if ($idCompanyUser === null) {
            return (new CustomerItemNumberCollectionResponseTransfer())->addError(
                (new ErrorTransfer())
                    ->setEntityIdentifier(static::ENTITY_IDENTIFIER_FIRST_ITEM)
                    ->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND),
            );
        }

        return $this->productExperienceManagementClient->deleteCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionDeleteRequestTransfer())
                ->setIdCompanyUser($idCompanyUser)
                ->setIsTransactional(true)
                ->addIdProductConcrete($idProductConcrete),
        );
    }
}
