<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\TaxSetTransfer;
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
 * @group ProductValidationStepTest
 * Add your own group annotations below this line
 */
class ProductValidationStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_APPROVAL_STATUS = 'approval_status';

    protected const string COLUMN_PRODUCT_STATUS = 'product_status';

    protected const string COLUMN_TAX_SET_NAME = 'tax_set_name';

    protected const string COLUMN_STORES = 'stores';

    protected const string APPROVAL_STATUS_APPROVED = 'approved';

    protected const string PRODUCT_STATUS_ACTIVE = 'active';

    protected const string TAX_SET_NAME = 'Product Validation Step Test Taxes';

    protected const string UNKNOWN_STORE_NAME = 'XX';

    protected const string MISSING_APPROVAL_STATUS_ERROR_FRAGMENT = 'Column \'approval_status\' has no value for this row';

    protected const string UNKNOWN_STORE_ERROR_FRAGMENT = 'The \'stores\' value \'XX\' is not valid';

    protected const string COLUMN_URL_EN_US = 'url.en_us';

    protected const string URL = '/en/validation-step-claimed-url';

    protected const string URL_TAKEN_ERROR_FRAGMENT = 'is already used for \'validation-step-url-valid\' in row 3';

    protected const string MISSING_ABSTRACT_PRODUCT_ERROR_FRAGMENT = 'does not exist in this import file or in the system';

    protected const string REJECTED_ABSTRACT_ROW_ERROR_FRAGMENT = 'is not imported because its row 2 has errors';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testReportsEveryErrorOfARowAndRemovesTheRow(): void
    {
        // Arrange
        $this->tester->haveTaxSet([TaxSetTransfer::NAME => static::TAX_SET_NAME]);
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->buildAbstractRow('validation-step-two-errors', '', static::UNKNOWN_STORE_NAME),
        ]);

        // Act
        $importStepResponseTransfer = $this->executeValidationStep($importStepRequestTransfer);

        // Assert
        $errorMessages = $this->getErrorMessages($importStepResponseTransfer);
        $this->assertFalse($importStepResponseTransfer->getIsSuccessful());
        $this->assertCount(2, $errorMessages);
        $this->assertStringContainsString(static::MISSING_APPROVAL_STATUS_ERROR_FRAGMENT, $errorMessages[0]);
        $this->assertStringContainsString(static::UNKNOWN_STORE_ERROR_FRAGMENT, $errorMessages[1]);
        $this->assertSame([], $importStepRequestTransfer->getRows());
    }

    public function testRejectsAConcreteRowWhoseAbstractRowIsRejectedAlsoWhenTheAbstractProductExists(): void
    {
        // Arrange
        $this->tester->haveTaxSet([TaxSetTransfer::NAME => static::TAX_SET_NAME]);
        $abstractSku = $this->tester->haveProductAbstract()->getSkuOrFail();
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->buildAbstractRow($abstractSku, '', 'DE'),
            3 => $this->buildConcreteRow($abstractSku, sprintf('%s-1', $abstractSku)),
            4 => $this->buildAbstractRow('validation-step-valid-abstract', static::APPROVAL_STATUS_APPROVED, 'DE'),
            5 => $this->buildConcreteRow('validation-step-valid-abstract', 'validation-step-valid-abstract-1'),
            6 => $this->buildConcreteRow('validation-step-unknown-abstract', 'validation-step-unknown-abstract-1'),
        ]);

        // Act
        $importStepResponseTransfer = $this->executeValidationStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([2, 3, 6], array_map(static fn ($importStepErrorTransfer): int => $importStepErrorTransfer->getCsvRowNumberOrFail(), $importStepResponseTransfer->getErrors()->getArrayCopy()));
        $this->assertStringContainsString(static::REJECTED_ABSTRACT_ROW_ERROR_FRAGMENT, $this->getErrorMessages($importStepResponseTransfer)[1]);
        $this->assertStringContainsString(static::MISSING_ABSTRACT_PRODUCT_ERROR_FRAGMENT, $this->getErrorMessages($importStepResponseTransfer)[2]);
        $this->assertSame([4, 5], array_keys($importStepRequestTransfer->getRows()));
    }

    public function testIgnoresTheUrlOfARejectedRowAndRejectsTheConcreteRowOfAnAbstractRowWithATakenUrl(): void
    {
        // Arrange
        $this->tester->haveTaxSet([TaxSetTransfer::NAME => static::TAX_SET_NAME]);
        $abstractSku = $this->tester->haveProductAbstract()->getSkuOrFail();
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->buildAbstractRow('validation-step-url-rejected', '', 'DE') + [static::COLUMN_URL_EN_US => static::URL],
            3 => $this->buildAbstractRow('validation-step-url-valid', static::APPROVAL_STATUS_APPROVED, 'DE') + [static::COLUMN_URL_EN_US => static::URL],
            4 => $this->buildAbstractRow($abstractSku, static::APPROVAL_STATUS_APPROVED, 'DE') + [static::COLUMN_URL_EN_US => static::URL],
            5 => $this->buildConcreteRow($abstractSku, sprintf('%s-1', $abstractSku)),
        ]);

        // Act
        $importStepResponseTransfer = $this->executeValidationStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([2, 4, 5], array_map(static fn ($importStepErrorTransfer): int => $importStepErrorTransfer->getCsvRowNumberOrFail(), $importStepResponseTransfer->getErrors()->getArrayCopy()));
        $this->assertStringContainsString(static::URL_TAKEN_ERROR_FRAGMENT, $this->getErrorMessages($importStepResponseTransfer)[1]);
        $this->assertSame([3], array_keys($importStepRequestTransfer->getRows()));
    }

    public function testPassesTheStoredValueToTheStepsForAValueThatDiffersOnlyInCase(): void
    {
        // Arrange
        $this->tester->haveTaxSet([TaxSetTransfer::NAME => static::TAX_SET_NAME]);
        $importStepRequestTransfer = $this->tester->createImportStepRequest([
            2 => $this->buildAbstractRow('Validation-Step-Case', static::APPROVAL_STATUS_APPROVED, 'DE'),
            3 => $this->buildAbstractRow('validation-step-case-other', static::APPROVAL_STATUS_APPROVED, 'de'),
            4 => $this->buildConcreteRow('validation-step-case', 'validation-step-case-1'),
        ]);

        // Act
        $importStepResponseTransfer = $this->executeValidationStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([], $this->getErrorMessages($importStepResponseTransfer));
        $this->assertSame('DE', $importStepRequestTransfer->getRows()[3][static::COLUMN_STORES]);
        $this->assertSame('Validation-Step-Case', $importStepRequestTransfer->getRows()[4][static::COLUMN_ABSTRACT_SKU]);
    }

    /**
     * @return array<string, string>
     */
    protected function buildAbstractRow(string $abstractSku, string $approvalStatus, string $stores): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => $abstractSku,
            static::COLUMN_CONCRETE_SKU => '',
            static::COLUMN_APPROVAL_STATUS => $approvalStatus,
            static::COLUMN_TAX_SET_NAME => static::TAX_SET_NAME,
            static::COLUMN_STORES => $stores,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function buildConcreteRow(string $abstractSku, string $concreteSku): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => $abstractSku,
            static::COLUMN_CONCRETE_SKU => $concreteSku,
            static::COLUMN_PRODUCT_STATUS => static::PRODUCT_STATUS_ACTIVE,
        ];
    }

    protected function executeValidationStep(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();

        return $factory->createProductValidationStep()->executeBatch($importStepRequestTransfer);
    }

    /**
     * @return array<string>
     */
    protected function getErrorMessages(ImportStepResponseTransfer $importStepResponseTransfer): array
    {
        return array_map(
            static fn ($importStepErrorTransfer): string => $importStepErrorTransfer->getErrorMessageOrFail(),
            $importStepResponseTransfer->getErrors()->getArrayCopy(),
        );
    }
}
