<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\SimpleProduct;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group SimpleProduct
 * @group SimpleProductValidationStepTest
 * Add your own group annotations below this line
 */
class SimpleProductValidationStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string PROPERTY_NAME_ABSTRACT_SKU_IN_FILE = 'Abstract SKU';

    protected const string PROPERTY_NAME_CONCRETE_SKU_IN_FILE = 'Concrete SKU';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testKeepsTheRowsOfNewSimpleProducts(): void
    {
        // Arrange
        $importStepRequestTransfer = $this->createRequest([
            2 => $this->buildRow('new-a', 'new-a-1'),
            3 => $this->buildRow('new-b', 'new-b-1'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertCount(0, $response->getErrors());
        $this->assertSame([2, 3], array_keys($importStepRequestTransfer->getRows()));
    }

    public function testKeepsTheRowThatUpdatesTheSingleConcreteProductOfItsAbstractProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct([], [ProductAbstractTransfer::SKU => uniqid('simple-', true)]);
        $importStepRequestTransfer = $this->createRequest([
            2 => $this->buildRow($productConcreteTransfer->getAbstractSkuOrFail(), $productConcreteTransfer->getSkuOrFail()),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame([2], array_keys($importStepRequestTransfer->getRows()));
    }

    public function testRejectsTheRowWhoseAbstractProductAlreadyHasAnotherConcreteProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct([], [ProductAbstractTransfer::SKU => uniqid('simple-', true)]);
        $importStepRequestTransfer = $this->createRequest([
            2 => $this->buildRow($productConcreteTransfer->getAbstractSkuOrFail(), 'another-concrete'),
            3 => $this->buildRow('new-a', 'new-a-1'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertCount(1, $response->getErrors());
        $this->assertSame(2, $response->getErrors()->offsetGet(0)->getCsvRowNumber());
        $this->assertSame(
            sprintf(
                "The value '%s' in field 'Abstract SKU' is not valid because the abstract product already has the concrete product '%s' and is not a simple product. Expected: an abstract product with exactly one concrete product; use the %s type for this product. Please update the value.",
                $productConcreteTransfer->getAbstractSkuOrFail(),
                $productConcreteTransfer->getSkuOrFail(),
                ProductExperienceManagementConfig::IMPORT_TYPE_PRODUCT_CSV,
            ),
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([3], array_keys($importStepRequestTransfer->getRows()), 'the rejected row is removed from the request');
    }

    public function testRejectsTheRowWhoseConcreteProductBelongsToAnotherAbstractProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct([], [ProductAbstractTransfer::SKU => uniqid('other-', true)]);
        $importStepRequestTransfer = $this->createRequest([
            2 => $this->buildRow('new-a', $productConcreteTransfer->getSkuOrFail()),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            sprintf(
                "The value '%s' in field 'Concrete SKU' is not valid because the concrete product belongs to the abstract product '%s'. Expected: a concrete SKU that is free or belongs to 'new-a'. Please update the value.",
                $productConcreteTransfer->getSkuOrFail(),
                $productConcreteTransfer->getAbstractSkuOrFail(),
            ),
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([], $importStepRequestTransfer->getRows());
    }

    public function testRejectsTheSecondRowOfABatchThatImportsTheSameAbstractProductWithAnotherConcreteProduct(): void
    {
        // Arrange
        $importStepRequestTransfer = $this->createRequest([
            2 => $this->buildRow('new-a', 'new-a-1'),
            3 => $this->buildRow('new-a', 'new-a-2'),
            4 => $this->buildRow('new-a', 'new-a-1'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertCount(1, $response->getErrors());
        $this->assertSame(3, $response->getErrors()->offsetGet(0)->getCsvRowNumber());
        $this->assertSame(
            "The value 'new-a' in field 'Abstract SKU' is not valid because an earlier row of this batch imports the same abstract product with the concrete product 'new-a-1'. Expected: one row per simple product. Please remove the duplicate row.",
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([2, 4], array_keys($importStepRequestTransfer->getRows()), 'a repeated row of the same pair is an update and passes');
    }

    public function testRejectsTheRowWithAnEmptyConcreteSkuAndLeavesAnEmptyAbstractSkuToTheAbstractStep(): void
    {
        // Arrange
        $importStepRequestTransfer = $this->createRequest([
            2 => $this->buildRow('', 'new-a-1'),
            3 => $this->buildRow('new-b', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertCount(1, $response->getErrors());
        $this->assertSame(3, $response->getErrors()->offsetGet(0)->getCsvRowNumber());
        $this->assertSame(
            "Column 'Concrete SKU' has no value for this row. This column cannot be empty, provide a value and try again.",
            $response->getErrors()->offsetGet(0)->getErrorMessage(),
        );
        $this->assertSame([2], array_keys($importStepRequestTransfer->getRows()));
    }

    /**
     * @return array<string, string>
     */
    protected function buildRow(string $abstractSku, string $concreteSku): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => $abstractSku,
            static::COLUMN_CONCRETE_SKU => $concreteSku,
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function createRequest(array $rows): ImportStepRequestTransfer
    {
        return $this->tester->createImportStepRequest(
            $rows,
            [
                static::COLUMN_ABSTRACT_SKU => static::PROPERTY_NAME_ABSTRACT_SKU_IN_FILE,
                static::COLUMN_CONCRETE_SKU => static::PROPERTY_NAME_CONCRETE_SKU_IN_FILE,
            ],
            ProductExperienceManagementConfig::IMPORT_TYPE_SIMPLE_PRODUCT_CSV,
        );
    }

    protected function executeStep(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();

        return $factory->createSimpleProductValidationStep()->executeBatch($importStepRequestTransfer);
    }
}
