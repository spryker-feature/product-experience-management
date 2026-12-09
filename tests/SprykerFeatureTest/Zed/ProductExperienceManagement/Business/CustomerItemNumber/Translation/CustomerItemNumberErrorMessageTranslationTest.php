<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Translation;

use Codeception\Test\Unit;
use ReflectionClass;
use SplFileObject;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

/**
 * The Back Office translates the facade error messages with the Zed translator, so every message
 * needs a row in each Zed translation file, and a translation must keep the placeholders of its message.
 *
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group CustomerItemNumber
 * @group Translation
 * @group CustomerItemNumberErrorMessageTranslationTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberErrorMessageTranslationTest extends Unit
{
    protected const string ERROR_MESSAGE_CONSTANT_PREFIX = 'CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_';

    protected const string TRANSLATION_FILE_PATTERN = '%s/data/translation/Zed/%s.csv';

    protected const string PLACEHOLDER_PATTERN = '/%[a-z_]+%/';

    /**
     * @var list<string>
     */
    protected const array LOCALES = ['en_US', 'de_DE'];

    /**
     * @dataProvider provideErrorMessagesPerLocale
     */
    public function testEveryErrorMessageHasATranslationWithTheSamePlaceholders(string $errorMessage, string $localeName): void
    {
        // Arrange
        $translations = $this->readTranslations($localeName);

        // Assert
        $this->assertArrayHasKey($errorMessage, $translations, sprintf('No %s translation for "%s".', $localeName, $errorMessage));
        $this->assertSame($this->extractPlaceholders($errorMessage), $this->extractPlaceholders($translations[$errorMessage]));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideErrorMessagesPerLocale(): array
    {
        $errorMessagesPerLocale = [];
        $constants = (new ReflectionClass(SharedProductExperienceManagementConfig::class))->getConstants();

        foreach ($constants as $constantName => $errorMessage) {
            if (!str_starts_with($constantName, static::ERROR_MESSAGE_CONSTANT_PREFIX)) {
                continue;
            }

            foreach (static::LOCALES as $localeName) {
                $errorMessagesPerLocale[sprintf('%s %s', $constantName, $localeName)] = [(string)$errorMessage, $localeName];
            }
        }

        return $errorMessagesPerLocale;
    }

    /**
     * @return array<string, string>
     */
    protected function readTranslations(string $localeName): array
    {
        $translationFile = new SplFileObject(sprintf(static::TRANSLATION_FILE_PATTERN, dirname(__DIR__, 7), $localeName));
        $translationFile->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);
        $translationFile->setCsvControl(',', '"', '\\');
        $translations = [];

        foreach ($translationFile as $row) {
            if (!is_array($row) || count($row) < 2) {
                continue;
            }

            $translations[(string)$row[0]] = (string)$row[1];
        }

        return $translations;
    }

    /**
     * @return list<string>
     */
    protected function extractPlaceholders(string $text): array
    {
        preg_match_all(static::PLACEHOLDER_PATTERN, $text, $matches);
        $placeholders = $matches[0];
        sort($placeholders);

        return $placeholders;
    }
}
