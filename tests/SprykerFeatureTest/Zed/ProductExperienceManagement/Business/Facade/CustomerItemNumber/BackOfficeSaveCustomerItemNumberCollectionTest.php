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
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementEntityManager;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementPersistenceFactory;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * The Back Office path of `saveCustomerItemNumberCollection()`: a request without a company user, where each
 * item names its own owner.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Facade
 * @group CustomerItemNumber
 * @group BackOfficeSaveCustomerItemNumberCollectionTest
 * Add your own group annotations below this line
 */
class BackOfficeSaveCustomerItemNumberCollectionTest extends Unit
{
    protected const string ERROR_ITEM_NUMBER_DUPLICATE = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE;

    protected const string ERROR_PRODUCT_ALREADY_MAPPED = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_ALREADY_MAPPED;

    protected const string ERROR_ITEM_NUMBER_REQUIRED = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED;

    protected const string ERROR_ITEM_NUMBER_INVALID_CHARACTERS = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_INVALID_CHARACTERS;

    protected const string ERROR_PRODUCT_NOT_FOUND = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_NOT_FOUND;

    protected const string ERROR_OWNER_NOT_FOUND = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND;

    protected const string ERROR_OWNER_LEVEL_NOT_SUPPORTED = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_LEVEL_NOT_SUPPORTED;

    protected const string ERROR_LIMIT_EXCEEDED = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED;

    protected const string PARAMETER_LIMIT = '%limit%';

    protected const string OWNER_KEY_PATTERN_COMPANY = 'c%d';

    protected ProductExperienceManagementBusinessTester $tester;

    protected CompanyTransfer $companyTransfer;

    protected ProductConcreteTransfer $productConcreteTransfer;

    protected ProductConcreteTransfer $secondProductConcreteTransfer;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY);
        $this->companyTransfer = $this->tester->haveCompany();
        $this->productConcreteTransfer = $this->tester->haveProduct();
        $this->secondProductConcreteTransfer = $this->tester->haveProduct();
    }

    public function testSaveReturnsOwnerNotFoundForABusinessUnitOfAnotherCompany(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT);
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitOfCompany($this->tester->haveCompany());
        $customerItemNumberTransfer = $this->createCompanyCustomerItemNumber($this->productConcreteTransfer, 'BU-1')
            ->setIdCompanyBusinessUnit($companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail());

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$customerItemNumberTransfer]),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
    }

    public function testSaveReturnsOwnerNotFoundForACustomerWithoutCompanyUserInTheCompany(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER);
        $customerOfAnotherCompanyTransfer = $this->tester->haveCustomerWithCompanyUser($this->tester->haveCompany());
        $customerItemNumberTransfer = $this->createCompanyCustomerItemNumber($this->productConcreteTransfer, 'CU-1')
            ->setIdCustomer($customerOfAnotherCompanyTransfer->getIdCustomerOrFail());

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$customerItemNumberTransfer]),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
    }

    public function testSaveReturnsOwnerNotFoundForAnUnknownCompany(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->tester->createCompanyCustomerItemNumber(
            999999999,
            $this->productConcreteTransfer->getIdProductConcreteOrFail(),
            'X-1',
        );

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([$customerItemNumberTransfer]),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
    }

    public function testSaveReturnsOwnerLevelNotSupportedAndSavesNothingForAnUnknownLevel(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel('unknown_level');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $this->createCompanyCustomerItemNumber($this->productConcreteTransfer, 'X-1'),
            ], false),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_LEVEL_NOT_SUPPORTED], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getCompanyOwnerKey()));
    }

    public function testSaveReturnsDuplicateForANumberThatDiffersOnlyInLetterCase(): void
    {
        // Arrange
        $this->haveCompanyCustomerItemNumber($this->productConcreteTransfer, 'ACME-1001');
        $customerItemNumberTransfers = [
            $this->createCompanyCustomerItemNumber($this->secondProductConcreteTransfer, 'acme-1001'),
            $this->createCompanyCustomerItemNumber($this->tester->haveProduct(), 'NEW-1'),
            $this->createCompanyCustomerItemNumber($this->tester->haveProduct(), 'new-1'),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers, false),
        );

        // Assert
        $this->assertSame(
            ['0' => static::ERROR_ITEM_NUMBER_DUPLICATE, '2' => static::ERROR_ITEM_NUMBER_DUPLICATE],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(2, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getCompanyOwnerKey()));
    }

    public function testSaveReturnsProductNotFoundForAnUnknownSkuOrId(): void
    {
        // Arrange
        $idCompany = $this->companyTransfer->getIdCompanyOrFail();
        $customerItemNumberTransfers = [
            (new CustomerItemNumberTransfer())->setIdCompany($idCompany)->setSku('unknown-sku-customer-item-number')->setItemNumber('X-1'),
            (new CustomerItemNumberTransfer())->setIdCompany($idCompany)->setIdProductConcrete(999999999)->setItemNumber('X-2'),
            (new CustomerItemNumberTransfer())->setIdCompany($idCompany)->setItemNumber('X-3'),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers),
        );

        // Assert
        $this->assertSame(
            ['0' => static::ERROR_PRODUCT_NOT_FOUND, '1' => static::ERROR_PRODUCT_NOT_FOUND, '2' => static::ERROR_PRODUCT_NOT_FOUND],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
    }

    public function testSaveSavesNothingAndReturnsAllErrorsWhenTransactional(): void
    {
        // Arrange
        $customerItemNumberTransfers = [
            $this->createCompanyCustomerItemNumber($this->productConcreteTransfer, ''),
            $this->createCompanyCustomerItemNumber($this->secondProductConcreteTransfer, 'VALID-1'),
            $this->createCompanyCustomerItemNumber($this->tester->haveProduct(), 'A|2'),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers, true),
        );

        // Assert
        $this->assertSame(
            ['0' => static::ERROR_ITEM_NUMBER_REQUIRED, '2' => static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer),
        );
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getCompanyOwnerKey()));
    }

    public function testSaveSavesTheValidItemsWhenNotTransactional(): void
    {
        // Arrange
        $customerItemNumberTransfers = [
            $this->createCompanyCustomerItemNumber($this->productConcreteTransfer, ''),
            $this->createCompanyCustomerItemNumber($this->secondProductConcreteTransfer, 'VALID-1'),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers, false),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_ITEM_NUMBER_REQUIRED], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertSame(1, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getCompanyOwnerKey()));
    }

    public function testSaveRejectsItemsAboveTheLimitWithTheLimitParameter(): void
    {
        // Arrange
        $this->tester->mockConfigMethod('getCustomerItemNumberLimitPerOwner', 2);
        $this->haveCompanyCustomerItemNumber($this->productConcreteTransfer, 'EXISTING-1');
        $anotherCompanyTransfer = $this->tester->haveCompany();
        $customerItemNumberTransfers = [
            $this->createCompanyCustomerItemNumber($this->secondProductConcreteTransfer, 'NEW-1'),
            $this->createCompanyCustomerItemNumber($this->tester->haveProduct(), 'NEW-2'),
            $this->tester->createCompanyCustomerItemNumber(
                $anotherCompanyTransfer->getIdCompanyOrFail(),
                $this->productConcreteTransfer->getIdProductConcreteOrFail(),
                'OTHER-1',
            ),
        ];

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest($customerItemNumberTransfers, false),
        );

        // Assert
        $this->assertCount(1, $customerItemNumberCollectionResponseTransfer->getErrors());
        $errorTransfer = $customerItemNumberCollectionResponseTransfer->getErrors()->offsetGet(0);
        $this->assertSame(static::ERROR_LIMIT_EXCEEDED, $errorTransfer->getMessage());
        $this->assertSame('1', $errorTransfer->getEntityIdentifier());
        $this->assertSame([static::PARAMETER_LIMIT => 2], $errorTransfer->getParameters());
        $this->assertSame(2, $this->tester->countCustomerItemNumberEntitiesByOwnerKey($this->getCompanyOwnerKey()));
        $this->assertSame(
            1,
            $this->tester->countCustomerItemNumberEntitiesByOwnerKey(sprintf(static::OWNER_KEY_PATTERN_COMPANY, $anotherCompanyTransfer->getIdCompanyOrFail())),
        );
    }

    /**
     * Simulates a parallel write: the entity manager stores another number for the same owner and product
     * right before the second item, so the owner + product unique index rejects that item. A transactional
     * request must then also undo the first item, which was already written.
     *
     * @disableTransaction
     */
    public function testSaveRollsBackTheEarlierWritesWhenALaterWriteFailsInATransactionalRequest(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $idCompany = $companyTransfer->getIdCompanyOrFail();
        $productExperienceManagementBusinessFactory = $this->tester->getProductExperienceManagementBusinessFactory();
        $productExperienceManagementBusinessFactory->setEntityManager($this->createEntityManagerWritingAParallelMappingFirst('FAIL-2'));

        // Act
        $customerItemNumberCollectionResponseTransfer = $productExperienceManagementBusinessFactory
            ->createCustomerItemNumberSaver()
            ->saveCustomerItemNumberCollection($this->tester->createCustomerItemNumberCollectionRequest([
                $this->tester->createCompanyCustomerItemNumber($idCompany, $this->productConcreteTransfer->getIdProductConcreteOrFail(), 'OK-1'),
                $this->tester->createCompanyCustomerItemNumber($idCompany, $this->secondProductConcreteTransfer->getIdProductConcreteOrFail(), 'FAIL-2'),
            ], true));

        // Assert
        $this->assertSame(['1' => static::ERROR_PRODUCT_ALREADY_MAPPED], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $this->assertSame(0, $this->tester->countCustomerItemNumberEntitiesByOwnerKey(sprintf(static::OWNER_KEY_PATTERN_COMPANY, $idCompany)));
    }

    /**
     * At customer level the owner is a customer with a company user in the company. When that company user is
     * removed the row stays, and the Back Office must still be able to switch it off.
     */
    public function testSaveDeactivatesTheRowOfACustomerWhoseCompanyUserWasRemoved(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumberOfACustomerWithoutCompanyUser('ORPHAN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $customerItemNumberTransfer
                    ->setIsActive(false)
                    ->setSource(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE)
                    ->setUpdatedBy('Admin User'),
            ]),
        );

        // Assert
        $this->assertSame([], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertFalse($customerItemNumberEntity->getIsActive());
        $this->assertSame('ORPHAN-1', $customerItemNumberEntity->getItemNumber());
        $this->assertSame(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE, $customerItemNumberEntity->getSource());
        $this->assertSame('Admin User', $customerItemNumberEntity->getUpdatedBy());
    }

    public function testSaveReturnsOwnerNotFoundAndChangesNothingWhenTheRowOfARemovedCompanyUserIsRenamed(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumberOfACustomerWithoutCompanyUser('ORPHAN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $customerItemNumberTransfer->setItemNumber('ORPHAN-2')->setIsActive(false),
            ]),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
        $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail());
        $this->assertSame('ORPHAN-1', $customerItemNumberEntity->getItemNumber());
        $this->assertTrue($customerItemNumberEntity->getIsActive());
    }

    public function testSaveReturnsOwnerNotFoundWhenTheRowOfARemovedCompanyUserIsKeptActive(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumberOfACustomerWithoutCompanyUser('ORPHAN-1');

        // Act
        $customerItemNumberCollectionResponseTransfer = $this->tester->getFacade()->saveCustomerItemNumberCollection(
            $this->tester->createCustomerItemNumberCollectionRequest([
                $customerItemNumberTransfer->setIsActive(true),
            ]),
        );

        // Assert
        $this->assertSame(['0' => static::ERROR_OWNER_NOT_FOUND], $this->tester->getErrorMessagesIndexedByEntityIdentifier($customerItemNumberCollectionResponseTransfer));
    }

    /**
     * Writes a row for a customer that has a company user in the company, then removes that company user: the
     * company and the customer stay, so nothing cascades and the row is left without a resolvable owner.
     */
    protected function haveCustomerItemNumberOfACustomerWithoutCompanyUser(string $itemNumber): CustomerItemNumberTransfer
    {
        $this->tester->mockCustomerItemNumberOwnerLevel(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER);
        $customerTransfer = $this->tester->haveCustomerWithCompanyUser($this->companyTransfer);

        $customerItemNumberTransfer = $this->tester->haveCustomerItemNumberWithResolvedOwner([
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $this->productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);

        $this->removeCompanyUsersOfCustomer($customerTransfer);

        return $customerItemNumberTransfer;
    }

    protected function removeCompanyUsersOfCustomer(CustomerTransfer $customerTransfer): void
    {
        SpyCompanyUserQuery::create()
            ->filterByFkCustomer($customerTransfer->getIdCustomerOrFail())
            ->delete();
    }

    protected function createEntityManagerWritingAParallelMappingFirst(string $failingItemNumber): ProductExperienceManagementEntityManager
    {
        $productExperienceManagementEntityManager = new class ($failingItemNumber) extends ProductExperienceManagementEntityManager {
            public function __construct(protected string $failingItemNumber)
            {
            }

            public function createCustomerItemNumber(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberTransfer
            {
                if ($customerItemNumberTransfer->getItemNumber() === $this->failingItemNumber) {
                    parent::createCustomerItemNumber((clone $customerItemNumberTransfer)->setItemNumber('PARALLEL-1'));
                }

                return parent::createCustomerItemNumber($customerItemNumberTransfer);
            }
        };
        $productExperienceManagementEntityManager->setFactory(new ProductExperienceManagementPersistenceFactory());

        return $productExperienceManagementEntityManager;
    }

    protected function haveCompanyCustomerItemNumber(ProductConcreteTransfer $productConcreteTransfer, string $itemNumber): CustomerItemNumberTransfer
    {
        return $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $this->companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $this->getCompanyOwnerKey(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
        ]);
    }

    protected function createCompanyCustomerItemNumber(ProductConcreteTransfer $productConcreteTransfer, string $itemNumber): CustomerItemNumberTransfer
    {
        return $this->tester->createCompanyCustomerItemNumber(
            $this->companyTransfer->getIdCompanyOrFail(),
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $itemNumber,
        );
    }

    protected function getCompanyOwnerKey(): string
    {
        return sprintf(static::OWNER_KEY_PATTERN_COMPANY, $this->companyTransfer->getIdCompanyOrFail());
    }
}
