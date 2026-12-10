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
 * @group Product
 * @group ProductPriceValidationStepTest
 * Add your own group annotations below this line
 */
class ProductPriceValidationStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_PRICE_DEFAULT_GROSS = 'price.default.de.eur.gross';

    protected const string COLUMN_PRICE_DEFAULT_NET = 'price.default.de.eur.net';

    protected const string COLUMN_PRICE_UNKNOWN_STORE_GROSS = 'price.default.xx.eur.gross';

    protected const string COLUMN_PRICE_UNKNOWN_STORE_NET = 'price.default.xx.eur.net';

    protected const string COLUMN_PRICE_UNKNOWN_CURRENCY_GROSS = 'price.default.de.xxx.gross';

    protected const string FILE_COLUMN_PRICE_DEFAULT_GROSS = 'Price (Default-DE-EUR-Gross)';

    protected const int VALID_ROW_NUMBER = 2;

    protected const int INVALID_ROW_NUMBER = 3;

    protected ProductExperienceManagementBusinessTester $tester;

    /**
     * @dataProvider mismatchingAmountDataProvider
     */
    public function testReportsAnAmountOutsideTheJobPriceFormatOnceAndRemovesOnlyItsRow(
        string $priceFormat,
        string $matchingAmount,
        string $mismatchingAmount,
        string $expectedErrorMessage,
    ): void {
        // Arrange
        $importStepRequestTransfer = $this->createRequest(
            [static::VALID_ROW_NUMBER => $this->buildRow($matchingAmount), static::INVALID_ROW_NUMBER => $this->buildRow($mismatchingAmount)],
            [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => $priceFormat]],
        );

        // Act
        $importStepResponseTransfer = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($importStepResponseTransfer->getIsSuccessful());
        $this->assertSame([static::INVALID_ROW_NUMBER => [$expectedErrorMessage]], $this->describeErrors($importStepResponseTransfer));
        $this->assertSame([static::VALID_ROW_NUMBER], array_keys($importStepRequestTransfer->getRows()));
    }

    /**
     * @return array<string, array<string>>
     */
    public function mismatchingAmountDataProvider(): array
    {
        return [
            'thousands separator in a decimal point job' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT,
                ' 1250.50 ',
                '1.250,50',
                'The \'Price (Default-DE-EUR-Gross)\' value \'1.250,50\' is not valid. Prices should be provided Decimal point (1250.50) format.',
            ],
            'decimal point in a decimal comma job' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA,
                '1250,50',
                '1250.50',
                'The \'Price (Default-DE-EUR-Gross)\' value \'1250.50\' is not valid. Prices should be provided Decimal comma (1250,50) format.',
            ],
            'decimal in a cents job' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_CENTS,
                '125050',
                '12.5',
                sprintf(ProductExperienceManagementBusinessTester::ERROR_MESSAGE_CENTS_PRICE_FORMAT, '12.5'),
            ],
            'amount above the price column range in a decimal point job' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT,
                '21474836.47',
                '21474836.48',
                'The \'Price (Default-DE-EUR-Gross)\' value \'21474836.48\' is not valid. Prices should be provided Decimal point (1250.50) format.',
            ],
            'amount rounded above the price column range in a decimal point job' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT,
                "12.50\n",
                '21474836.475',
                'The \'Price (Default-DE-EUR-Gross)\' value \'21474836.475\' is not valid. Prices should be provided Decimal point (1250.50) format.',
            ],
        ];
    }

    /**
     * @dataProvider separatedAmountDataProvider
     */
    public function testValidatesAnAmountAsCentsForAJobWithoutConfiguration(string $separatedAmount): void
    {
        // Arrange
        $importStepRequestTransfer = $this->createRequest(
            [static::VALID_ROW_NUMBER => $this->buildRow('125050'), static::INVALID_ROW_NUMBER => $this->buildRow($separatedAmount)],
            [],
        );

        // Act
        $importStepResponseTransfer = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame(
            [static::INVALID_ROW_NUMBER => [sprintf(ProductExperienceManagementBusinessTester::ERROR_MESSAGE_CENTS_PRICE_FORMAT, $separatedAmount)]],
            $this->describeErrors($importStepResponseTransfer),
        );
        $this->assertSame([static::VALID_ROW_NUMBER], array_keys($importStepRequestTransfer->getRows()));
    }

    /**
     * @return array<string, array<string>>
     */
    public function separatedAmountDataProvider(): array
    {
        return [
            'decimal point' => ['12.5'],
            'decimal comma' => ['12,5'],
        ];
    }

    /**
     * @dataProvider unknownStoreOrCurrencyDataProvider
     *
     * @param array<string, string> $priceColumns
     */
    public function testReportsAnUnknownStoreOrCurrencyOnceAndRemovesTheRow(array $priceColumns, string $expectedErrorMessage): void
    {
        // Arrange
        $importStepRequestTransfer = $this->createRequest(
            [static::INVALID_ROW_NUMBER => [static::COLUMN_ABSTRACT_SKU => 'sku'] + $priceColumns],
            [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT]],
        );

        // Act
        $importStepResponseTransfer = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([static::INVALID_ROW_NUMBER => [$expectedErrorMessage]], $this->describeErrors($importStepResponseTransfer));
        $this->assertSame([], $importStepRequestTransfer->getRows());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function unknownStoreOrCurrencyDataProvider(): array
    {
        return [
            'unknown store in the gross and the net column' => [
                [static::COLUMN_PRICE_UNKNOWN_STORE_GROSS => '24.90', static::COLUMN_PRICE_UNKNOWN_STORE_NET => '20.90'],
                'The value \'XX\' in price column is not valid because the store does not exist. Expected: an existing store name.',
            ],
            'unknown currency' => [
                [static::COLUMN_PRICE_UNKNOWN_CURRENCY_GROSS => '24.90'],
                'The value \'XXX\' in price column is not valid because the currency does not exist. Expected: an existing currency code.',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function buildRow(string $grossAmount): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => 'sku',
            static::COLUMN_PRICE_DEFAULT_GROSS => $grossAmount,
            static::COLUMN_PRICE_DEFAULT_NET => '',
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    protected function createRequest(array $rows, array $importJobConfiguration): ImportStepRequestTransfer
    {
        return $this->tester
            ->createImportStepRequest($rows, [static::COLUMN_PRICE_DEFAULT_GROSS => static::FILE_COLUMN_PRICE_DEFAULT_GROSS])
            ->setImportJobConfiguration($importJobConfiguration);
    }

    protected function executeStep(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $productExperienceManagementBusinessFactory */
        $productExperienceManagementBusinessFactory = $this->tester->getFactory();

        return $productExperienceManagementBusinessFactory->createProductPriceValidationStep()->executeBatch($importStepRequestTransfer);
    }

    /**
     * @return array<int, array<string>>
     */
    protected function describeErrors(ImportStepResponseTransfer $importStepResponseTransfer): array
    {
        $errorMessagesByRow = [];

        foreach ($importStepResponseTransfer->getErrors() as $importStepErrorTransfer) {
            $errorMessagesByRow[$importStepErrorTransfer->getCsvRowNumberOrFail()][] = $importStepErrorTransfer->getErrorMessageOrFail();
        }

        return $errorMessagesByRow;
    }
}
