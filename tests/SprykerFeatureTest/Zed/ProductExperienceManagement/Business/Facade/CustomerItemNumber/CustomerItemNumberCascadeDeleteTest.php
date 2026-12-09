<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\Facade\CustomerItemNumber;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Orm\Zed\Company\Persistence\SpyCompanyQuery;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnitQuery;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use Orm\Zed\Customer\Persistence\SpyCustomerQuery;
use Orm\Zed\Product\Persistence\SpyProductLocalizedAttributesQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Facade
 * @group CustomerItemNumber
 * @group CustomerItemNumberCascadeDeleteTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberCascadeDeleteTest extends Unit
{
    protected ProductExperienceManagementBusinessTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected CompanyTransfer $otherCompanyTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->companyTransfer = $this->tester->haveCompany();
        $this->otherCompanyTransfer = $this->tester->haveCompany();
    }

    public function testDeletingACompanyDeletesItsMappingsOnly(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail());
        $otherCustomerItemNumberTransfer = $this->haveCustomerItemNumber($this->otherCompanyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail());

        // Act
        SpyCompanyQuery::create()->filterByIdCompany($this->companyTransfer->getIdCompanyOrFail())->delete();

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
    }

    public function testDeletingACompanyBusinessUnitDeletesItsMappingsOnly(): void
    {
        // Arrange
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitOfCompany($this->companyTransfer);
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail(), [
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('bu%d', $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail()),
        ]);
        $otherCustomerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail());

        // Act
        SpyCompanyBusinessUnitQuery::create()->filterByIdCompanyBusinessUnit($companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail())->delete();

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
    }

    public function testDeletingACustomerDeletesItsMappingsOnly(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomerWithCompanyUser($this->companyTransfer);
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail(), [
            CustomerItemNumberTransfer::ID_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d-cu%d', $this->companyTransfer->getIdCompanyOrFail(), $customerTransfer->getIdCustomerOrFail()),
        ]);
        $otherCustomerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail());

        // Act
        SpyCompanyUserQuery::create()->filterByFkCustomer($customerTransfer->getIdCustomerOrFail())->delete();
        SpyCustomerQuery::create()->filterByIdCustomer($customerTransfer->getIdCustomerOrFail())->delete();

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
    }

    public function testDeletingAProductConcreteDeletesItsMappingsOnly(): void
    {
        // Arrange
        $idProductConcrete = $this->tester->haveProduct()->getIdProductConcreteOrFail();
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $idProductConcrete);
        $otherCustomerItemNumberTransfer = $this->haveCustomerItemNumber($this->companyTransfer, $this->tester->haveProduct()->getIdProductConcreteOrFail());

        // Act
        SpyProductLocalizedAttributesQuery::create()->filterByFkProduct($idProductConcrete)->delete();
        SpyProductQuery::create()->filterByIdProduct($idProductConcrete)->delete();

        // Assert
        $this->assertNull($this->tester->findCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
        $this->assertNotNull($this->tester->findCustomerItemNumberEntity($otherCustomerItemNumberTransfer->getIdCustomerItemNumberOrFail()));
    }

    /**
     * @param array<string, mixed> $seed
     */
    protected function haveCustomerItemNumber(CompanyTransfer $companyTransfer, int $idProductConcrete, array $seed = []): CustomerItemNumberTransfer
    {
        return $this->tester->haveCustomerItemNumber($seed + [
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => sprintf('c%d', $companyTransfer->getIdCompanyOrFail()),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $idProductConcrete,
            CustomerItemNumberTransfer::ITEM_NUMBER => sprintf('ITEM-%d', $idProductConcrete),
        ]);
    }
}
