<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataExport;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Export
 * @group CategoryExportTest
 * Add your own group annotations below this line
 */
class CategoryExportTest extends Unit
{
    protected const string FIXTURE_EXAMPLE = 'category-csv-example.csv';

    protected const string COLUMN_CATEGORY_CODE = 'Category Code';

    protected const string COLUMN_PARENT_CATEGORY_CODE = 'Parent Category Code';

    protected const string COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES = 'Additional Parent Category Codes';

    protected const string COLUMN_STORES = 'Stores';

    protected const string COLUMN_IS_IN_MENU = 'In Menu';

    protected const string COLUMN_NAME_DE_DE = 'Name (DE-DE)';

    protected const string COLUMN_META_TITLE_EN_US = 'Meta Title (EN-US)';

    protected const string COLUMN_IMAGE_LARGE_EN_US_1 = 'Image Large (EN-US-1)';

    protected const string COLUMN_IMAGE_LARGE_EN_US_2 = 'Image Large (EN-US-2)';

    protected const string COLUMN_IMAGE_LARGE_DEFAULT_1 = 'Image Large (Default-1)';

    protected const string COLUMN_IMAGE_LARGE_EN_US_3 = 'Image Large (EN-US-3)';

    protected const string COLUMN_IMAGE_LARGE_EN_US_4 = 'Image Large (EN-US-4)';

    protected const string PLACEHOLDER_SORT_ORDER = 'sort_order';

    protected const int SORT_ORDER_FAR_AWAY = 100000;

    protected const string KEY_PREFIX = 'csv-test-';

    protected const string INTERNAL_COLUMN_ID_CATEGORY = '_id_category';

    protected const string INTERNAL_COLUMN_CURSOR_ID = '_cursor_id';

    protected ProductExperienceManagementBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setUpCategoryImportDependencies();
    }

    public function testExportsEveryCategoryParentsFirstWithTheColumnsOfTheImport(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile, $shopParentKey] = $this->loadFixtureUnderAShopCategory();
        $this->importRows($rows, $propertyNamesInFile);
        $columns = array_values($propertyNamesInFile);

        // Act
        $exportedRows = $this->exportAllRows($columns);

        // Assert
        $exportedKeys = array_column($exportedRows, static::COLUMN_CATEGORY_CODE);
        $testRows = array_values(array_filter($exportedRows, static fn (array $row): bool => str_starts_with($row[static::COLUMN_CATEGORY_CODE], static::KEY_PREFIX)));
        $this->assertSame(count(array_unique($exportedKeys)), count($exportedKeys), 'every category is exported once');
        $positionByKey = array_flip(array_column($testRows, static::COLUMN_CATEGORY_CODE));
        $this->assertEqualsCanonicalizing(array_column($rows, ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE), array_keys($positionByKey), 'every imported category is exported');

        foreach ($rows as $row) {
            $parentCategoryKey = $row[ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE];

            if (isset($positionByKey[$parentCategoryKey])) {
                $this->assertLessThan($positionByKey[$row[ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE]], $positionByKey[$parentCategoryKey], 'parents come before their children');
            }
        }

        $rowsByKey = array_column($testRows, null, static::COLUMN_CATEGORY_CODE);
        $this->assertSame('csv-test-root', $rowsByKey['csv-test-outdoor'][static::COLUMN_PARENT_CATEGORY_CODE]);
        $this->assertSame($shopParentKey, $rowsByKey['csv-test-root'][static::COLUMN_PARENT_CATEGORY_CODE]);
        $this->assertSame('csv-test-campaigns', $rowsByKey['csv-test-watches'][static::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES]);
        $this->assertSame('AT;DE', $rowsByKey['csv-test-tents'][static::COLUMN_STORES], 'inherited stores are exported');
        $this->assertSame('no', $rowsByKey['csv-test-campaigns'][static::COLUMN_IS_IN_MENU]);
        $this->assertSame('Zelte', $rowsByKey['csv-test-tents'][static::COLUMN_NAME_DE_DE]);
        $this->assertSame('Tents for every trip', $rowsByKey['csv-test-tents'][static::COLUMN_META_TITLE_EN_US]);
        $this->assertSame('https://placehold.co/800x600.png?text=Outdoor+EN+L2', $rowsByKey['csv-test-outdoor'][static::COLUMN_IMAGE_LARGE_EN_US_2]);
        $this->assertSame('https://placehold.co/800x600.png?text=Watches+All+L1', $rowsByKey['csv-test-watches'][static::COLUMN_IMAGE_LARGE_EN_US_1], 'Default images are exported per locale');
        $this->assertSame('', $rowsByKey['csv-test-watches'][static::COLUMN_IMAGE_LARGE_DEFAULT_1]);
    }

    public function testNumbersTheImagesOfASetByPositionWhateverSortOrdersTheyCarry(): void
    {
        // Arrange
        $categoryTransfer = $this->tester->haveLocalizedCategory();
        $this->tester->haveDefaultCategoryImageSet($categoryTransfer, ProductExperienceManagementBusinessTester::LOCALE_EN_US, [
            [static::SORT_ORDER_FAR_AWAY, 'https://example.com/far-away.png'],
            [7, 'https://example.com/first-of-two.png'],
            [0, 'https://example.com/back-office-default.png'],
            [7, 'https://example.com/second-of-two.png'],
        ]);
        $columns = [static::COLUMN_CATEGORY_CODE, static::COLUMN_IMAGE_LARGE_EN_US_1, static::COLUMN_IMAGE_LARGE_EN_US_2, static::COLUMN_IMAGE_LARGE_EN_US_3, static::COLUMN_IMAGE_LARGE_EN_US_4];

        // Act
        $exportedRows = array_column($this->exportAllRows($columns), null, static::COLUMN_CATEGORY_CODE);
        $imageNumbers = $this->tester->getBusinessFactory()->createCategoryPlaceholderProvider()->getPlaceholderValues()[static::PLACEHOLDER_SORT_ORDER];

        // Assert
        $exportedRow = $exportedRows[$categoryTransfer->getCategoryKeyOrFail()];
        $this->assertSame('https://example.com/back-office-default.png', $exportedRow[static::COLUMN_IMAGE_LARGE_EN_US_1], 'sort order 0 is exported');
        $this->assertSame('https://example.com/first-of-two.png', $exportedRow[static::COLUMN_IMAGE_LARGE_EN_US_2], 'equal sort orders keep both images');
        $this->assertSame('https://example.com/second-of-two.png', $exportedRow[static::COLUMN_IMAGE_LARGE_EN_US_3]);
        $this->assertSame('https://example.com/far-away.png', $exportedRow[static::COLUMN_IMAGE_LARGE_EN_US_4]);
        $this->assertContains('4', $imageNumbers);
        $this->assertLessThan(static::SORT_ORDER_FAR_AWAY, count($imageNumbers), 'the number of image columns follows the number of images, not the sort order');
    }

    public function testACategoryCreatedDuringTheExportDoesNotSkipOrRepeatTheOthers(): void
    {
        // Arrange
        $categoryTransfer = $this->tester->haveLocalizedCategory();
        $childCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $categoryTransfer->getCategoryNode()]);
        $dataProvider = $this->tester->getBusinessFactory()->createCategoryExportDataProvider();
        $columns = [static::COLUMN_CATEGORY_CODE];
        [$exportedCategoryIds, $lastId] = $this->exportCategoryIdsUntil($dataProvider, $columns, (string)$childCategoryTransfer->getIdCategoryOrFail());
        $siblingCreatedDuringTheExport = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $categoryTransfer->getParentCategoryNode()]);

        // Act
        while (($batch = $dataProvider->getBatch($this->createExportDataProviderRequest($columns, 3, $lastId))) !== []) {
            $exportedCategoryIds = [...$exportedCategoryIds, ...array_column($batch, static::INTERNAL_COLUMN_ID_CATEGORY)];
            $lastId = (int)end($batch)[static::INTERNAL_COLUMN_CURSOR_ID];
        }

        // Assert
        $this->assertSame(array_values(array_unique($exportedCategoryIds)), $exportedCategoryIds, 'no category is exported twice');
        $this->assertContains((string)$categoryTransfer->getIdCategoryOrFail(), $exportedCategoryIds);
        $this->assertNotContains((string)$siblingCreatedDuringTheExport->getIdCategoryOrFail(), $exportedCategoryIds, 'a category created behind the cursor waits for the next export');
    }

    public function testTheExportedRowsReImportWithoutErrors(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile, $shopParentKey] = $this->loadFixtureUnderAShopCategory();
        $this->importRows($rows, $propertyNamesInFile);
        $headerToSystemName = array_flip($propertyNamesInFile);
        $reImportRows = [];

        foreach ($this->exportAllRows(array_values($propertyNamesInFile)) as $index => $exportedRow) {
            if (!str_starts_with($exportedRow[static::COLUMN_CATEGORY_CODE], static::KEY_PREFIX)) {
                continue;
            }

            $row = [];

            foreach ($exportedRow as $header => $value) {
                if (isset($headerToSystemName[$header])) {
                    $row[$headerToSystemName[$header]] = $value;
                }
            }

            $reImportRows[$index + 2] = $row;
        }

        // Act
        $errorsByRow = $this->importRows($reImportRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertSame('Tents for every trip', $this->findMetaTitle('csv-test-tents'));
    }

    /**
     * @return array{0: array<int, array<string, string>>, 1: array<string, string>, 2: string} Rows, property names in file, parent key
     */
    protected function loadFixtureUnderAShopCategory(): array
    {
        [$rows, $propertyNamesInFile] = $this->tester->loadCategoryFixture(static::FIXTURE_EXAMPLE);
        $shopParentKey = $this->tester->haveCategoryWithStores([ProductExperienceManagementBusinessTester::STORE_DE, ProductExperienceManagementBusinessTester::STORE_AT])->getCategoryKeyOrFail();
        $rows[2][ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE] = $shopParentKey;

        return [$rows, $propertyNamesInFile, $shopParentKey];
    }

    /**
     * @param array<string> $columns
     *
     * @return array{0: array<string>, 1: int} Exported category ids and the cursor after the row of the category
     */
    protected function exportCategoryIdsUntil(ExportDataProviderInterface $dataProvider, array $columns, string $idCategory): array
    {
        $exportedCategoryIds = [];
        $lastId = 0;

        while (!in_array($idCategory, $exportedCategoryIds, true) && ($batch = $dataProvider->getBatch($this->createExportDataProviderRequest($columns, 1, $lastId))) !== []) {
            $exportedCategoryIds[] = $batch[0][static::INTERNAL_COLUMN_ID_CATEGORY];
            $lastId = (int)$batch[0][static::INTERNAL_COLUMN_CURSOR_ID];
        }

        return [$exportedCategoryIds, $lastId];
    }

    /**
     * @param array<string> $columns
     *
     * @return array<int, array<string, string>>
     */
    protected function exportAllRows(array $columns): array
    {
        $factory = $this->tester->getBusinessFactory();
        $dataProvider = $factory->createCategoryExportDataProvider();
        $exportedRows = [];
        $lastId = 0;

        while (($batch = $dataProvider->getBatch($this->createExportDataProviderRequest($columns, 3, $lastId))) !== []) {
            foreach ($factory->createCategoryExportSteps() as $exportStep) {
                $batch = $exportStep->exportRows((new ExportStepRequestTransfer())->setRows($batch)->setColumns($columns));
            }

            $lastId = (int)end($batch)['_cursor_id'];
            $exportedRows = [...$exportedRows, ...$batch];
        }

        return $exportedRows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<int, array<string>>
     */
    protected function importRows(array $rows, array $propertyNamesInFile): array
    {
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest($rows, $propertyNamesInFile);
        $errorsByRow = [];

        foreach ($this->tester->getBusinessFactory()->createCategoryImportSteps() as $step) {
            foreach ($step->executeBatch($importStepRequestTransfer)->getErrors() as $importStepErrorTransfer) {
                $errorsByRow[$importStepErrorTransfer->getCsvRowNumberOrFail()][] = $importStepErrorTransfer->getErrorMessageOrFail();
            }
        }

        $this->tester->resetCategoryImportCaches();

        return $errorsByRow;
    }

    protected function findMetaTitle(string $categoryKey): ?string
    {
        foreach ($this->tester->findCategoryByKey($categoryKey)?->getLocalizedAttributes() ?? [] as $categoryLocalizedAttributesTransfer) {
            if ($categoryLocalizedAttributesTransfer->getLocaleOrFail()->getLocaleName() === ProductExperienceManagementBusinessTester::LOCALE_EN_US) {
                return $categoryLocalizedAttributesTransfer->getMetaTitle();
            }
        }

        return null;
    }

    /**
     * @param array<string> $columns
     */
    protected function createExportDataProviderRequest(array $columns, int $limit, int $cursor): ExportDataProviderRequestTransfer
    {
        return (new ExportDataProviderRequestTransfer())
            ->setColumns($columns)
            ->setLimit($limit)
            ->setCursor($cursor);
    }
}
