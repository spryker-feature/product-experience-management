<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreator;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule\ItemNumberFormatValidatorRule;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group CustomerItemNumber
 * @group Validator
 * @group Rule
 * @group ItemNumberFormatValidatorRuleTest
 * Add your own group annotations below this line
 */
class ItemNumberFormatValidatorRuleTest extends Unit
{
    protected const string ERROR_ITEM_NUMBER_REQUIRED = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED;

    protected const string ERROR_ITEM_NUMBER_TOO_LONG = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG;

    protected const string ERROR_ITEM_NUMBER_INVALID_CHARACTERS = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_INVALID_CHARACTERS;

    /**
     * @dataProvider getItemNumbersDataProvider
     */
    public function testValidateReturnsTheExpectedErrorForTheDefaultPattern(?string $itemNumber, ?string $expectedErrorMessage): void
    {
        // Arrange
        $itemNumberFormatValidatorRule = new ItemNumberFormatValidatorRule(new CustomerItemNumberErrorCreator());

        // Act
        $errorCollectionTransfer = $itemNumberFormatValidatorRule->validate(
            new ArrayObject([5 => (new CustomerItemNumberTransfer())->setItemNumber($itemNumber)]),
        );

        // Assert
        if ($expectedErrorMessage === null) {
            $this->assertCount(0, $errorCollectionTransfer->getErrors());

            return;
        }

        $this->assertCount(1, $errorCollectionTransfer->getErrors());
        $this->assertSame($expectedErrorMessage, $errorCollectionTransfer->getErrors()->offsetGet(0)->getMessage());
        $this->assertSame('5', $errorCollectionTransfer->getErrors()->offsetGet(0)->getEntityIdentifier());
    }

    /**
     * @return array<string, array<string|null>>
     */
    protected function getItemNumbersDataProvider(): array
    {
        return [
            'letters, digits and separators' => ['A-1/2 (x)_#+:.', null],
            'unicode letters' => ['Ärmel-É 12', null],
            '255 multibyte characters' => [str_repeat('Ä', 255), null],
            'null' => [null, static::ERROR_ITEM_NUMBER_REQUIRED],
            'empty' => ['', static::ERROR_ITEM_NUMBER_REQUIRED],
            '256 characters' => [str_repeat('A', 256), static::ERROR_ITEM_NUMBER_TOO_LONG],
            'pipe' => ['A|1', static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            'percent' => ['A%1', static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            'markup' => ['<b>', static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            'tab' => ["A\t1", static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            '4-byte digit' => ['ABC-𝟏', static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            '4-byte letter' => ['𝐀𝐁𝐂-123', static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
            'invalid utf-8' => ["A\xC31", static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS],
        ];
    }

    public function testValidateRejectsAControlCharacterWhenAProjectPatternAllowsEverything(): void
    {
        // Arrange
        $itemNumberFormatValidatorRule = new class (new CustomerItemNumberErrorCreator()) extends ItemNumberFormatValidatorRule {
            protected const string ALLOWED_CHARACTERS_PATTERN = '/^.+$/su';
        };

        // Act
        $errorCollectionTransfer = $itemNumberFormatValidatorRule->validate(new ArrayObject([
            (new CustomerItemNumberTransfer())->setItemNumber("A\x001"),
            (new CustomerItemNumberTransfer())->setItemNumber('A|1'),
        ]));

        // Assert
        $this->assertCount(1, $errorCollectionTransfer->getErrors());
        $this->assertSame(static::ERROR_ITEM_NUMBER_INVALID_CHARACTERS, $errorCollectionTransfer->getErrors()->offsetGet(0)->getMessage());
        $this->assertSame('0', $errorCollectionTransfer->getErrors()->offsetGet(0)->getEntityIdentifier());
    }

    public function testValidateReturnsTheMaxLengthParameter(): void
    {
        // Arrange
        $itemNumberFormatValidatorRule = new ItemNumberFormatValidatorRule(new CustomerItemNumberErrorCreator());

        // Act
        $errorCollectionTransfer = $itemNumberFormatValidatorRule->validate(
            new ArrayObject([(new CustomerItemNumberTransfer())->setItemNumber(str_repeat('A', 256))]),
        );

        // Assert
        $this->assertSame(['%max%' => 255], $errorCollectionTransfer->getErrors()->offsetGet(0)->getParameters());
    }
}
