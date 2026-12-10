<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group Product
 * @group ProductConcreteStepTest
 */
class ProductConcreteStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_PRODUCT_STATUS = 'product_status';

    protected const string PROPERTY_NAME_PRODUCT_STATUS_IN_FILE = 'Product Status';

    protected const string PROPERTY_NAME_ABSTRACT_SKU_IN_FILE = 'Abstract SKU';

    protected const string CONCRETE_SKU = 'concrete-sku-product-status-test';

    protected const int CSV_ROW_NUMBER = 3;

    protected ProductExperienceManagementBusinessTester $tester;

    protected function _after(): void
    {
        $this->createStep()->resetCache();

        parent::_after();
    }

    public function testReturnsErrorWhenProductStatusIsAnAbstractProductStatus(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildConcreteRow('approved')];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            'The \'Product Status\' value \'approved\' is not valid. Supported values are: active, inactive.',
            $this->findProductStatusErrorMessage($response),
        );
    }

    public function testReturnsErrorWhenProductStatusIsEmpty(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildConcreteRow('')];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            'Column \'Product Status\' has no value for this row. Provide a value and try again. Supported values are: active, inactive',
            $this->findProductStatusErrorMessage($response),
        );
    }

    public function testReturnsNoProductStatusErrorWhenProductStatusIsActive(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildConcreteRow('active')];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertNull($this->findProductStatusErrorMessage($response));
    }

    public function testReturnsNoProductStatusErrorWhenProductStatusIsCapitalized(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildConcreteRow('Inactive')];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertNull($this->findProductStatusErrorMessage($response));
    }

    public function testResolvesAnAbstractProductCreatedAfterItWasCachedAsMissingOnceTheCacheIsReset(): void
    {
        // Arrange
        $abstractSku = uniqid('abstract-sku-cache-reset-', true);
        $concreteSku = uniqid('concrete-sku-cache-reset-', true);
        $row = $this->buildConcreteRow('active', $abstractSku, $concreteSku);
        $step = $this->createStep();

        $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER => $row]));
        $this->tester->haveProductAbstract([ProductAbstractTransfer::SKU => $abstractSku]);
        $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER + 1 => $row]));
        $isCreatedBeforeReset = $this->hasProductConcrete($concreteSku);

        // Act
        $step->resetCache();
        $step->executeBatch($this->tester->createImportStepRequest([static::CSV_ROW_NUMBER + 2 => $row]));

        // Assert
        $this->assertFalse($isCreatedBeforeReset, 'Without a reset the miss recorded by the first batch shadows the abstract product created afterwards');
        $this->assertTrue($this->hasProductConcrete($concreteSku), 'After the reset the step looks the abstract product up again and finds it');
    }

    protected function createStep(): AbstractProductImportStep
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep $step */
        $step = $factory->createProductConcreteStep();

        return $step;
    }

    protected function hasProductConcrete(string $concreteSku): bool
    {
        return SpyProductQuery::create()->filterBySku($concreteSku)->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function buildConcreteRow(string $productStatus, string $abstractSku = '', string $concreteSku = self::CONCRETE_SKU): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => $abstractSku,
            static::COLUMN_CONCRETE_SKU => $concreteSku,
            static::COLUMN_PRODUCT_STATUS => $productStatus,
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function executeStep(array $rows): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();

        return $this->tester->executeImportStepAfterValidation(
            $factory->createProductConcreteStep(),
            $this->tester->createImportStepRequest($rows, [static::COLUMN_PRODUCT_STATUS => static::PROPERTY_NAME_PRODUCT_STATUS_IN_FILE]),
            [$factory->createProductCoreValidator()],
        );
    }

    protected function findProductStatusErrorMessage(ImportStepResponseTransfer $response): ?string
    {
        foreach ($response->getErrors() as $error) {
            if (str_contains((string)$error->getErrorMessage(), static::PROPERTY_NAME_PRODUCT_STATUS_IN_FILE)) {
                return $error->getErrorMessage();
            }
        }

        return null;
    }
}
