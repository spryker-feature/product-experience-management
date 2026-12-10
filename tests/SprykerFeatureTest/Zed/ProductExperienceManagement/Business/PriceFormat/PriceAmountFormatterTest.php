<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\PriceFormat;

use Codeception\Test\Unit;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as ProductExperienceManagementSharedConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat\PriceAmountFormatter;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group PriceFormat
 * @group PriceAmountFormatterTest
 * Add your own group annotations below this line
 */
class PriceAmountFormatterTest extends Unit
{
    protected const string POINT = ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT;

    protected const string COMMA = ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA;

    protected const string CENTS = ProductExperienceManagementSharedConfig::PRICE_FORMAT_CENTS;

    protected const int EUR_FRACTION_DIGITS = 2;

    protected const int JPY_FRACTION_DIGITS = 0;

    protected const int KWD_FRACTION_DIGITS = 3;

    /**
     * @dataProvider amountDataProvider
     */
    public function testFormatsCentsInThePriceFormatSoTheValueParsesBackToTheSameCents(
        int $cents,
        ?string $priceFormat,
        string $expectedAmount,
        int $fractionDigits = self::EUR_FRACTION_DIGITS,
    ): void {
        // Act
        $amount = $this->createPriceAmountFormatter()->format($cents, $priceFormat, $fractionDigits);

        // Assert
        $this->assertSame($expectedAmount, $amount);
        $this->assertSame($cents, $this->createPriceAmountFormatter()->parse($amount, $priceFormat, $fractionDigits));
    }

    /**
     * @return array<string, array<int|string|null>>
     */
    public function amountDataProvider(): array
    {
        return [
            'point' => [125050, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT, '1250.50'],
            'point, one cent' => [1, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT, '0.01'],
            'comma' => [125050, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA, '1250,50'],
            'cents' => [125050, ProductExperienceManagementSharedConfig::PRICE_FORMAT_CENTS, '125050'],
            'no configuration' => [125050, null, '125050'],
            'point, zero' => [0, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT, '0.00'],
            'comma, zero' => [0, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA, '0,00'],
            'point, one unit' => [100, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT, '1.00'],
            'comma, one unit' => [100, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA, '1,00'],
            'point, int maximum' => [2147483647, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT, '21474836.47'],
            'comma, int maximum' => [2147483647, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA, '21474836,47'],
            'point, currency without fraction digits' => [1250, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_POINT, '1250', static::JPY_FRACTION_DIGITS],
            'comma, currency with three fraction digits' => [1250, ProductExperienceManagementSharedConfig::PRICE_FORMAT_DECIMAL_COMMA, '1,250', static::KWD_FRACTION_DIGITS],
        ];
    }

    /**
     * @dataProvider validAmountDataProvider
     */
    public function testParsesAValidAmountIntoCents(
        string $amount,
        string $priceFormat,
        int $expectedCents,
        int $fractionDigits = self::EUR_FRACTION_DIGITS
    ): void {
        // Arrange
        $priceAmountFormatter = $this->createPriceAmountFormatter();

        // Act
        $isValid = $priceAmountFormatter->isValid($amount, $priceFormat, $fractionDigits);
        $cents = $priceAmountFormatter->parse($amount, $priceFormat, $fractionDigits);

        // Assert
        $this->assertTrue($isValid);
        $this->assertSame($expectedCents, $cents);
    }

    /**
     * @return array<string, array<int|string>>
     */
    public function validAmountDataProvider(): array
    {
        return [
            'point, integer' => ['1250', static::POINT, 125000],
            'point, one fraction digit' => ['1250.5', static::POINT, 125050],
            'point, two fraction digits' => ['1250.50', static::POINT, 125050],
            'point, float precision trap' => ['19.99', static::POINT, 1999],
            'point, one cent' => ['0.01', static::POINT, 1],
            'comma, integer' => ['1250', static::COMMA, 125000],
            'comma, one fraction digit' => ['1250,5', static::COMMA, 125050],
            'comma, two fraction digits' => ['1250,50', static::COMMA, 125050],
            'comma, float precision trap' => ['19,99', static::COMMA, 1999],
            'cents' => ['125050', static::CENTS, 125050],
            'cents, zero' => ['0', static::CENTS, 0],
            'cents, largest storable amount' => ['2147483647', static::CENTS, 2147483647],
            'point, largest storable amount' => ['21474836.47', static::POINT, 2147483647],
            'point, currency without fraction digits' => ['1250', static::POINT, 1250, static::JPY_FRACTION_DIGITS],
            'comma, currency without fraction digits' => ['1250', static::COMMA, 1250, static::JPY_FRACTION_DIGITS],
            'point, currency with three fraction digits' => ['1.250', static::POINT, 1250, static::KWD_FRACTION_DIGITS],
            'comma, currency with three fraction digits, one digit' => ['1,5', static::COMMA, 1500, static::KWD_FRACTION_DIGITS],
            'cents, currency with three fraction digits' => ['1250', static::CENTS, 1250, static::KWD_FRACTION_DIGITS],
            'point, rounded down' => ['1.334', static::POINT, 133],
            'point, rounded up from half' => ['1.335', static::POINT, 134],
            'point, rounded up' => ['1.336', static::POINT, 134],
            'point, only the first dropped digit decides' => ['1.3349', static::POINT, 133],
            'point, four fraction digits rounded up' => ['2.3456', static::POINT, 235],
            'comma, four fraction digits rounded down' => ['2,8814', static::COMMA, 288],
            'point, rounding carries into the integer part' => ['9.995', static::POINT, 1000],
            'point, smallest amount rounded up to one cent' => ['0.005', static::POINT, 1],
            'point, largest storable amount after rounding' => ['21474836.474', static::POINT, 2147483647],
            'point, currency without fraction digits, rounded up' => ['1250.5', static::POINT, 1251, static::JPY_FRACTION_DIGITS],
            'comma, currency without fraction digits, rounded down' => ['1250,49', static::COMMA, 1250, static::JPY_FRACTION_DIGITS],
            'point, currency with three fraction digits, rounded up' => ['1.2345', static::POINT, 1235, static::KWD_FRACTION_DIGITS],
        ];
    }

    /**
     * @dataProvider invalidAmountDataProvider
     */
    public function testRejectsAnAmountThatDoesNotMatchTheFormat(string $amount, string $priceFormat, int $fractionDigits = self::EUR_FRACTION_DIGITS): void
    {
        // Act
        $isValid = $this->createPriceAmountFormatter()->isValid($amount, $priceFormat, $fractionDigits);

        // Assert
        $this->assertFalse($isValid);
    }

    /**
     * @return array<string, array<int|string>>
     */
    public function invalidAmountDataProvider(): array
    {
        return [
            'point, thousands separator' => ['1,250.50', static::POINT],
            'point, wrong separator' => ['1250,50', static::POINT],
            'point, space inside' => ['1 250.50', static::POINT],
            'point, trailing separator' => ['1250.', static::POINT],
            'comma, thousands separator' => ['1.250,50', static::COMMA],
            'comma, wrong separator' => ['1250.50', static::COMMA],
            'cents, decimal point' => ['12.5', static::CENTS],
            'cents, decimal comma' => ['12,5', static::CENTS],
            'unsupported format' => ['125050', ';'],
            'cents, above the storable amount' => ['2147483648', static::CENTS],
            'point, above the storable amount' => ['21474836.48', static::POINT],
            'comma, beyond the integer range' => ['99999999999999999999,99', static::COMMA],
            'point, beyond the integer range, rounded up' => ['99999999999999999999.999', static::POINT],
            'point, above the storable amount after rounding' => ['21474836.475', static::POINT],
            'point, trailing line break' => ["12.50\n", static::POINT],
            'point, negative' => ['-1250.50', static::POINT],
            'comma, negative' => ['-1250,5', static::COMMA],
            'cents, negative' => ['-125050', static::CENTS],
            'point, negative zero' => ['-0', static::POINT],
            'point, leading plus sign' => ['+1.00', static::POINT],
            'comma, leading plus sign' => ['+1,00', static::COMMA],
            'point, missing integer part' => ['.5', static::POINT],
            'comma, missing integer part' => [',5', static::COMMA],
            'point, sign only' => ['-', static::POINT],
            'cents, sign only' => ['-', static::CENTS],
        ];
    }

    public function testParsesAnEmptyAmountToNull(): void
    {
        // Act
        $cents = $this->createPriceAmountFormatter()->parse('', static::POINT, static::EUR_FRACTION_DIGITS);

        // Assert
        $this->assertNull($cents);
    }

    public function testResolvesAMissingPriceFormatToCents(): void
    {
        // Act
        $priceFormat = $this->createPriceAmountFormatter()->resolvePriceFormat(null);

        // Assert
        $this->assertSame(static::CENTS, $priceFormat);
    }

    protected function createPriceAmountFormatter(): PriceAmountFormatter
    {
        return new PriceAmountFormatter(new ProductExperienceManagementConfig());
    }
}
