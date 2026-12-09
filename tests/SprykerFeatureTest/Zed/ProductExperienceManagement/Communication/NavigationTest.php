<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication;

use Codeception\Test\Unit;
use SimpleXMLElement;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group NavigationTest
 * Add your own group annotations below this line
 */
class NavigationTest extends Unit
{
    protected const string NAVIGATION_SCHEMA_PATH = '/src/SprykerFeature/Zed/ProductExperienceManagement/Communication/navigation.xml';

    protected const string PRESENTATION_PATH_PATTERN = '/src/SprykerFeature/Zed/ProductExperienceManagement/Presentation/%s/%s.twig';

    protected const string TRANSLATION_PATH_PATTERN = '/data/translation/Zed/%s.csv';

    protected const string CONTROLLER_CLASS_PATTERN = 'SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\%sController';

    protected const string PARENT_NAVIGATION_KEY = 'catalog';

    protected const string NAVIGATION_KEY = 'customer-item-number';

    protected const string EXPECTED_BUNDLE = 'product-experience-management';

    protected const string EXPECTED_CONTROLLER = 'customer-item-number';

    protected const string EXPECTED_ACTION = 'index';

    protected const string EXPECTED_LABEL = 'Customer Item Numbers';

    /**
     * @var list<string>
     */
    protected const array TRANSLATION_LOCALES = ['en_US', 'de_DE'];

    public function testCustomerItemNumberPageIsRegisteredUnderCatalog(): void
    {
        // Act
        $navigationItem = $this->findCustomerItemNumberNavigationItem();

        // Assert
        $this->assertNotNull($navigationItem);
        $this->assertSame(static::EXPECTED_BUNDLE, (string)$navigationItem->bundle);
        $this->assertSame(static::EXPECTED_CONTROLLER, (string)$navigationItem->controller);
        $this->assertSame(static::EXPECTED_ACTION, (string)$navigationItem->action);
        $this->assertSame(static::EXPECTED_LABEL, (string)$navigationItem->label);
    }

    /**
     * A navigation entry that names a controller action which does not exist advertises a page that
     * answers with 404, and nothing else in the build reports it.
     */
    public function testCustomerItemNumberNavigationItemPointsToAnExistingControllerAction(): void
    {
        // Arrange
        $navigationItem = $this->findCustomerItemNumberNavigationItem();
        $this->assertNotNull($navigationItem);

        // Act
        $controllerClass = sprintf(
            static::CONTROLLER_CLASS_PATTERN,
            $this->convertDashedNameToStudlyCaps((string)$navigationItem->controller),
        );

        // Assert
        $this->assertTrue(class_exists($controllerClass));
        $this->assertTrue(method_exists($controllerClass, sprintf('%sAction', (string)$navigationItem->action)));
    }

    public function testCustomerItemNumberNavigationItemPointsToAnExistingTemplate(): void
    {
        // Arrange
        $navigationItem = $this->findCustomerItemNumberNavigationItem();
        $this->assertNotNull($navigationItem);

        // Act
        $templatePath = $this->getModuleDirectory() . sprintf(
            static::PRESENTATION_PATH_PATTERN,
            $this->convertDashedNameToStudlyCaps((string)$navigationItem->controller),
            (string)$navigationItem->action,
        );

        // Assert
        $this->assertFileExists($templatePath);
    }

    /**
     * Without a row in every shipped locale the Back Office menu falls back to the source text, so a
     * German operator sees the English label.
     */
    public function testNavigationLabelIsTranslatedInEveryShippedLocale(): void
    {
        foreach (static::TRANSLATION_LOCALES as $locale) {
            // Act
            $translations = $this->readTranslations($locale);

            // Assert
            $this->assertArrayHasKey(static::EXPECTED_LABEL, $translations, $locale);
            $this->assertNotSame('', $translations[static::EXPECTED_LABEL], $locale);
        }
    }

    protected function findCustomerItemNumberNavigationItem(): ?SimpleXMLElement
    {
        $navigationDefinition = simplexml_load_file($this->getModuleDirectory() . static::NAVIGATION_SCHEMA_PATH);
        $this->assertNotFalse($navigationDefinition);

        $navigationItems = $navigationDefinition
            ->{static::PARENT_NAVIGATION_KEY}
            ->pages
            ->{static::NAVIGATION_KEY};

        return $navigationItems->count() === 0 ? null : $navigationItems;
    }

    /**
     * @return array<string, string>
     */
    protected function readTranslations(string $locale): array
    {
        $translations = [];
        $handle = fopen($this->getModuleDirectory() . sprintf(static::TRANSLATION_PATH_PATTERN, $locale), 'r');
        $this->assertNotFalse($handle);

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $translations[$row[0]] = $row[1] ?? '';
        }
        fclose($handle);

        return $translations;
    }

    protected function convertDashedNameToStudlyCaps(string $dashedName): string
    {
        return str_replace(' ', '', ucwords(str_replace('-', ' ', $dashedName)));
    }

    protected function getModuleDirectory(): string
    {
        return dirname(__DIR__, 5);
    }
}
