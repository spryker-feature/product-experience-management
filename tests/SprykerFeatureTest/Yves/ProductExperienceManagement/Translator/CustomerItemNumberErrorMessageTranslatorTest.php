<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Yves\ProductExperienceManagement\Translator;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\ErrorTransfer;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use SplFileObject;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory;
use SprykerFeature\Yves\ProductExperienceManagement\Translator\CustomerItemNumberErrorMessageTranslator;
use SprykerFeatureTest\Yves\ProductExperienceManagement\ProductExperienceManagementYvesTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Yves
 * @group ProductExperienceManagement
 * @group Translator
 * @group CustomerItemNumberErrorMessageTranslatorTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberErrorMessageTranslatorTest extends Unit
{
    protected const string ERROR_MESSAGE_CONSTANT_PREFIX = 'CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_';

    protected const string GLOSSARY_FILE_PATH = '%s/data/import/glossary.csv';

    protected const string PLACEHOLDER_PATTERN = '/%[a-z_]+%/';

    protected const string LOCALE_NAME = 'de_DE';

    /**
     * @var list<string>
     */
    protected const array LOCALES = ['en_US', 'de_DE'];

    protected ProductExperienceManagementYvesTester $tester;

    public function testTranslateErrorsTranslatesTheGlossaryKeyOfTheErrorWithItsParameters(): void
    {
        // Arrange
        $parameters = [ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_MAX => 255];
        $this->mockLocaleClient();
        $glossaryStorageClientMock = $this->createMock(GlossaryStorageClientInterface::class);
        $glossaryStorageClientMock->expects($this->once())
            ->method('translate')
            ->with(
                CustomerItemNumberErrorMessageTranslator::GLOSSARY_KEYS[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG],
                static::LOCALE_NAME,
                $parameters,
            )
            ->willReturn('Die Kundenartikelnummer darf max. 255 Zeichen haben.');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_GLOSSARY_STORAGE, $glossaryStorageClientMock);

        // Act
        $errorMessages = (new ProductExperienceManagementFactory())
            ->createCustomerItemNumberErrorMessageTranslator()
            ->translateErrors(new ArrayObject([
                (new ErrorTransfer())
                    ->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG)
                    ->setParameters($parameters),
            ]));

        // Assert
        $this->assertSame(['Die Kundenartikelnummer darf max. 255 Zeichen haben.'], $errorMessages);
    }

    public function testTranslateErrorsLogsAWarningAndUsesTheGenericGlossaryKeyForAnUnknownMessage(): void
    {
        // Arrange
        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn(static::LOCALE_NAME);
        $glossaryStorageClientMock = $this->createMock(GlossaryStorageClientInterface::class);
        $glossaryStorageClientMock->expects($this->once())
            ->method('translate')
            ->with(CustomerItemNumberErrorMessageTranslator::GLOSSARY_KEY_ERROR_GENERIC, static::LOCALE_NAME, [])
            ->willReturn('generic');
        $loggerMock = $this->createMock(LoggerInterface::class);
        $loggerMock->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Unknown error.'));
        $customerItemNumberErrorMessageTranslator = $this->getMockBuilder(CustomerItemNumberErrorMessageTranslator::class)
            ->setConstructorArgs([$glossaryStorageClientMock, $localeClientMock])
            ->onlyMethods(['getLogger'])
            ->getMock();
        $customerItemNumberErrorMessageTranslator->method('getLogger')->willReturn($loggerMock);

        // Act
        $errorMessages = $customerItemNumberErrorMessageTranslator->translateErrors(
            new ArrayObject([(new ErrorTransfer())->setMessage('Unknown error.')]),
        );

        // Assert
        $this->assertSame(['generic'], $errorMessages);
    }

    public function testTranslateErrorsDoesNotLogForAKnownMessage(): void
    {
        // Arrange
        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn(static::LOCALE_NAME);
        $glossaryStorageClientMock = $this->createMock(GlossaryStorageClientInterface::class);
        $glossaryStorageClientMock->method('translate')->willReturn('translated');
        $customerItemNumberErrorMessageTranslator = $this->getMockBuilder(CustomerItemNumberErrorMessageTranslator::class)
            ->setConstructorArgs([$glossaryStorageClientMock, $localeClientMock])
            ->onlyMethods(['getLogger'])
            ->getMock();
        $customerItemNumberErrorMessageTranslator->expects($this->never())->method('getLogger');

        // Act
        $errorMessages = $customerItemNumberErrorMessageTranslator->translateErrors(new ArrayObject([
            (new ErrorTransfer())->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED),
        ]));

        // Assert
        $this->assertSame(['translated'], $errorMessages);
    }

    public function testGlossaryKeysHasNoKeyForAMessageThatIsNoErrorConstant(): void
    {
        // Arrange
        $errorMessages = array_column(static::provideErrorMessagesPerLocale(), 0);

        // Act
        $staleErrorMessages = array_diff(array_keys(CustomerItemNumberErrorMessageTranslator::GLOSSARY_KEYS), $errorMessages);

        // Assert
        $this->assertSame([], array_values($staleErrorMessages));
    }

    /**
     * @dataProvider provideErrorMessagesPerLocale
     */
    public function testEveryErrorMessageHasAGlossaryKeyWithATranslationWithTheSamePlaceholders(string $errorMessage, string $localeName): void
    {
        // Arrange
        $translations = $this->readGlossary($localeName);

        // Assert
        $this->assertArrayHasKey($errorMessage, CustomerItemNumberErrorMessageTranslator::GLOSSARY_KEYS);
        $glossaryKey = CustomerItemNumberErrorMessageTranslator::GLOSSARY_KEYS[$errorMessage];
        $this->assertArrayHasKey($glossaryKey, $translations, sprintf('No %s glossary row for "%s".', $localeName, $glossaryKey));
        $this->assertSame($this->extractPlaceholders($errorMessage), $this->extractPlaceholders($translations[$glossaryKey]));
    }

    /**
     * @dataProvider provideLocales
     */
    public function testTheGenericGlossaryKeyHasATranslation(string $localeName): void
    {
        // Act
        $translations = $this->readGlossary($localeName);

        // Assert
        $this->assertArrayHasKey(CustomerItemNumberErrorMessageTranslator::GLOSSARY_KEY_ERROR_GENERIC, $translations);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideLocales(): array
    {
        return ['en_US' => ['en_US'], 'de_DE' => ['de_DE']];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideErrorMessagesPerLocale(): array
    {
        $errorMessagesPerLocale = [];

        foreach ((new ReflectionClass(ProductExperienceManagementConfig::class))->getConstants() as $constantName => $errorMessage) {
            if (!str_starts_with($constantName, static::ERROR_MESSAGE_CONSTANT_PREFIX)) {
                continue;
            }

            foreach (static::LOCALES as $localeName) {
                $errorMessagesPerLocale[sprintf('%s %s', $constantName, $localeName)] = [(string)$errorMessage, $localeName];
            }
        }

        return $errorMessagesPerLocale;
    }

    protected function mockLocaleClient(): void
    {
        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn(static::LOCALE_NAME);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE, $localeClientMock);
    }

    /**
     * @return array<string, string>
     */
    protected function readGlossary(string $localeName): array
    {
        $glossaryFile = new SplFileObject(sprintf(static::GLOSSARY_FILE_PATH, dirname(__DIR__, 5)));
        $glossaryFile->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);
        $glossaryFile->setCsvControl(',', '"', '\\');
        $translations = [];

        foreach ($glossaryFile as $row) {
            if (!is_array($row) || count($row) < 3 || $row[2] !== $localeName) {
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
