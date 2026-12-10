<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Product\Persistence\SpyProductAbstractStore;
use Orm\Zed\Product\Persistence\SpyProductAbstractStoreQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractStoreStep;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group DataImport
 * @group ImportStep
 * @group Product
 * @group ProductAbstractStoreStepTest
 * Add your own group annotations below this line
 */
class ProductAbstractStoreStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_STORES = 'stores';

    protected const string PROPERTY_NAME_STORES_IN_FILE = 'Stores';

    protected const int CSV_ROW_NUMBER = 2;

    protected const string UNKNOWN_STORE_NAME = 'UNKNOWN_STORE';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testRejectsAStoreListSeparatedByComma(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();

        // Act
        $response = $this->executeStep($productAbstractTransfer->getSkuOrFail(), 'DE,AT');

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            'The \'Stores\' value \'DE,AT\' is not valid. Store names should be separated by semicolon “;”, for example “DE;AT”',
            $response->getErrors()->offsetGet(0)->getErrorMessageOrFail(),
        );
    }

    public function testRejectsAnEmptyStoreList(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();

        // Act
        $response = $this->executeStep($productAbstractTransfer->getSkuOrFail(), '');

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertStringStartsWith(
            'Column \'Stores\' has no value for this row. Provide a value and try again. Supported values are: ',
            $response->getErrors()->offsetGet(0)->getErrorMessageOrFail(),
        );
        $this->assertStringContainsString('DE', $response->getErrors()->offsetGet(0)->getErrorMessageOrFail());
    }

    public function testAcceptsAStoreListSeparatedBySemicolon(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();

        // Act
        $response = $this->executeStep($productAbstractTransfer->getSkuOrFail(), 'DE; AT');

        // Assert
        $this->assertTrue($response->getIsSuccessful());
    }

    public function testExecuteBatchReplacesStoreRelationsWithStoresFromFile(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();
        $this->haveProductAbstractStores($productAbstractTransfer->getIdProductAbstractOrFail(), [ProductExperienceManagementBusinessTester::STORE_DE, ProductExperienceManagementBusinessTester::STORE_AT]);

        // Act
        $response = $this->executeStep($productAbstractTransfer->getSkuOrFail(), ProductExperienceManagementBusinessTester::STORE_DE);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame([$this->getIdStore(ProductExperienceManagementBusinessTester::STORE_DE)], $this->findStoreIds($productAbstractTransfer->getIdProductAbstractOrFail()));
    }

    public function testExecuteBatchAddsStoreRelationFromFile(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();
        $this->haveProductAbstractStores($productAbstractTransfer->getIdProductAbstractOrFail(), [ProductExperienceManagementBusinessTester::STORE_DE]);

        // Act
        $response = $this->executeStep($productAbstractTransfer->getSkuOrFail(), ProductExperienceManagementBusinessTester::STORE_DE . ';' . ProductExperienceManagementBusinessTester::STORE_AT);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertEqualsCanonicalizing([$this->getIdStore(ProductExperienceManagementBusinessTester::STORE_DE), $this->getIdStore(ProductExperienceManagementBusinessTester::STORE_AT)], $this->findStoreIds($productAbstractTransfer->getIdProductAbstractOrFail()));
    }

    public function testExecuteBatchReturnsErrorAndKeepsStoreRelationsWhenStoreFromFileDoesNotExist(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();
        $this->haveProductAbstractStores($productAbstractTransfer->getIdProductAbstractOrFail(), [ProductExperienceManagementBusinessTester::STORE_DE, ProductExperienceManagementBusinessTester::STORE_AT]);

        // Act
        $response = $this->executeStep($productAbstractTransfer->getSkuOrFail(), ProductExperienceManagementBusinessTester::STORE_DE . ';' . static::UNKNOWN_STORE_NAME);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(static::CSV_ROW_NUMBER, $response->getErrors()->offsetGet(0)->getCsvRowNumber());
        $this->assertStringContainsString(static::UNKNOWN_STORE_NAME, $response->getErrors()->offsetGet(0)->getErrorMessageOrFail());
        $this->assertEqualsCanonicalizing([$this->getIdStore(ProductExperienceManagementBusinessTester::STORE_DE), $this->getIdStore(ProductExperienceManagementBusinessTester::STORE_AT)], $this->findStoreIds($productAbstractTransfer->getIdProductAbstractOrFail()));
    }

    protected function executeStep(string $abstractSku, string $stores): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $productAbstractStoreStep = $this->createStep();
        $productAbstractStoreStep->resetCache();

        return $this->tester->executeImportStepAfterValidation(
            $productAbstractStoreStep,
            $this->tester->createImportStepRequest(
                [static::CSV_ROW_NUMBER => [static::COLUMN_ABSTRACT_SKU => $abstractSku, static::COLUMN_STORES => $stores]],
                [static::COLUMN_STORES => static::PROPERTY_NAME_STORES_IN_FILE],
            ),
            [$factory->createProductStoreValidator()],
        );
    }

    protected function createStep(): ProductAbstractStoreStep
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();

        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductAbstractStoreStep $productAbstractStoreStep */
        $productAbstractStoreStep = $factory->createProductAbstractStoreStep();

        return $productAbstractStoreStep;
    }

    /**
     * @param array<string> $storeNames
     */
    protected function haveProductAbstractStores(int $idProductAbstract, array $storeNames): void
    {
        foreach ($storeNames as $storeName) {
            (new SpyProductAbstractStore())
                ->setFkProductAbstract($idProductAbstract)
                ->setFkStore($this->getIdStore($storeName))
                ->save();
        }
    }

    protected function getIdStore(string $storeName): int
    {
        return $this->tester->getLocator()->store()->facade()->getStoreByName($storeName)->getIdStoreOrFail();
    }

    /**
     * @return array<int>
     */
    protected function findStoreIds(int $idProductAbstract): array
    {
        $storeIds = [];

        foreach (SpyProductAbstractStoreQuery::create()->filterByFkProductAbstract($idProductAbstract)->find() as $productAbstractStoreEntity) {
            $storeIds[] = $productAbstractStoreEntity->getFkStore();
        }

        return $storeIds;
    }
}
