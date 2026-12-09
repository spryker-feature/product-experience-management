<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement;

use ArrayObject;
use Codeception\Actor;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\LocaleTransfer;

/**
 * Inherited Methods
 *
 * @method void wantTo($text)
 * @method void wantToTest($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 *
 * @SuppressWarnings(PHPMD)
 */
class ProductExperienceManagementBusinessTester extends Actor
{
    use _generated\ProductExperienceManagementBusinessTesterActions;

    protected const string LOCALE_NAME = 'en_US';

    public function haveCompanyBusinessUnitOfCompany(CompanyTransfer $companyTransfer): CompanyBusinessUnitTransfer
    {
        return $this->haveCompanyBusinessUnit([CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail()]);
    }

    public function haveCustomerWithCompanyUser(CompanyTransfer $companyTransfer): CustomerTransfer
    {
        $customerTransfer = $this->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);

        $this->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
        ]);

        return $customerTransfer;
    }

    /**
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function createCustomerItemNumberCollectionRequest(
        array $customerItemNumberTransfers,
        ?bool $isTransactional = null,
    ): CustomerItemNumberCollectionRequestTransfer {
        return (new CustomerItemNumberCollectionRequestTransfer())
            ->setCustomerItemNumbers(new ArrayObject($customerItemNumberTransfers))
            ->setIsTransactional($isTransactional);
    }

    public function createCompanyCustomerItemNumber(int $idCompany, int $idProductConcrete, string $itemNumber): CustomerItemNumberTransfer
    {
        return (new CustomerItemNumberTransfer())
            ->setIdCompany($idCompany)
            ->setIdProductConcrete($idProductConcrete)
            ->setItemNumber($itemNumber);
    }

    /**
     * @return array<string, string>
     */
    public function getErrorMessagesIndexedByEntityIdentifier(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
    ): array {
        $errorMessages = [];

        foreach ($customerItemNumberCollectionResponseTransfer->getErrors() as $errorTransfer) {
            $errorMessages[(string)$errorTransfer->getEntityIdentifier()] = (string)$errorTransfer->getMessage();
        }

        ksort($errorMessages);

        return $errorMessages;
    }
}
