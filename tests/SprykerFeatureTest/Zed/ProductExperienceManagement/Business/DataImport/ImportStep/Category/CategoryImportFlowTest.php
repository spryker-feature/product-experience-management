<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Spryker\Zed\Category\Dependency\CategoryEvents;
use Spryker\Zed\CategoryImage\Dependency\CategoryImageEvents;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\Url\Dependency\UrlEvents;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group Category
 * @group CategoryImportFlowTest
 * Add your own group annotations below this line
 */
class CategoryImportFlowTest extends Unit
{
    protected const string FIXTURE_EXAMPLE = 'category-csv-example.csv';

    protected const string FIXTURE_NEGATIVE_EXAMPLE = 'category-csv-negative-example.csv';

    protected const string KEY_ROOT = 'csv-test-root';

    protected const string KEY_OUTDOOR = 'csv-test-outdoor';

    protected const string KEY_TENTS = 'csv-test-tents';

    protected const string KEY_CAMPING_TENTS = 'csv-test-camping-tents';

    protected const string KEY_CAMPAIGNS = 'csv-test-campaigns';

    protected const string KEY_WATCHES = 'csv-test-watches';

    protected const string IMAGE_LOCALE_DEFAULT = 'Default';

    protected ProductExperienceManagementBusinessTester $tester;

    /**
     * @var array<string, array<int>> Event name => entity ids the write step of the last batch returned
     */
    protected array $publishedEntityIdsByEventName = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setUpCategoryImportDependencies();
    }

    public function testImportsTheExampleFileAsOneTree(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile, $shopParentKey] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $rows[8] = $this->tester->buildCategoryRow([
            ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_WATCHES,
            ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Outdoor watches, last row',
        ]);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertPublishEvents([CategoryEvents::CATEGORY_NODE_PUBLISH, CategoryEvents::CATEGORY_TREE_PUBLISH, UrlEvents::URL_PUBLISH, UrlEvents::ENTITY_SPY_URL_REDIRECT_CREATE, CategoryImageEvents::CATEGORY_IMAGE_CATEGORY_PUBLISH], 'a created tree with stores and images publishes its nodes, the tree, the URLs, the redirect of the row renamed within the batch and the images');
        $this->assertArrayNotHasKey(CategoryEvents::CATEGORY_NODE_UNPUBLISH, $this->publishedEntityIdsByEventName);
        $this->assertSame($shopParentKey, $this->tester->findParentCategoryKey(static::KEY_ROOT), 'the top row hangs under the category of the shop');
        $this->assertSame(static::KEY_ROOT, $this->tester->findParentCategoryKey(static::KEY_OUTDOOR));
        $this->assertSame(static::KEY_TENTS, $this->tester->findParentCategoryKey(static::KEY_CAMPING_TENTS), 'grandchildren hang under the child created above them');
        $this->assertSame('Tents for every trip', $this->findMetaTitle(static::KEY_TENTS));
        $this->assertSame([ProductExperienceManagementBusinessTester::STORE_AT, ProductExperienceManagementBusinessTester::STORE_DE], $this->tester->findCategoryStoreNames(static::KEY_TENTS));
        $this->assertSame([ProductExperienceManagementBusinessTester::STORE_DE], $this->tester->findCategoryStoreNames(static::KEY_CAMPING_TENTS));
        $this->assertFalse($this->tester->findCategoryByKey(static::KEY_TENTS)?->getIsActive(), 'no in a flag cell switches it off');
        $this->assertTrue($this->tester->findCategoryByKey(static::KEY_OUTDOOR)?->getIsActive());
        $this->assertSame(50, $this->tester->findCategoryByKey(static::KEY_OUTDOOR)?->getCategoryNode()?->getNodeOrder());
        $outdoorUrls = $this->tester->findCategoryNodeUrls(static::KEY_OUTDOOR);
        $this->assertStringStartsWith('/en/', $outdoorUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'the URL starts with the language of the locale');
        $this->assertStringEndsWith('/csv-root/outdoor', $outdoorUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'the URL carries the names of the ancestors below the root');
        $this->assertSame($outdoorUrls[ProductExperienceManagementBusinessTester::LOCALE_DE_DE] . '/zelte/campingzelte', $this->tester->findCategoryNodeUrls(static::KEY_CAMPING_TENTS)[ProductExperienceManagementBusinessTester::LOCALE_DE_DE], 'a grandchild appends the names of its parent and its own');
        $this->assertSame([$shopParentKey, static::KEY_ROOT, static::KEY_OUTDOOR, static::KEY_TENTS], array_slice($this->tester->findAscendantCategoryKeys(static::KEY_CAMPING_TENTS), -4), 'the closure table holds every ancestor of a grandchild');
        $imageUrls = $this->tester->findCategoryLargeImageUrls(static::KEY_OUTDOOR);
        $this->assertSame('https://placehold.co/800x600.png?text=Outdoor+EN+L2', $imageUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US][2]);
        $this->assertSame('https://placehold.co/800x600.png?text=Outdoor+DE+L1', $imageUrls[ProductExperienceManagementBusinessTester::LOCALE_DE_DE][1]);
        $this->assertArrayNotHasKey(static::IMAGE_LOCALE_DEFAULT, $imageUrls, 'a Default image is written per locale, never as a set without locale');
        $watchesImageUrls = $this->tester->findCategoryLargeImageUrls(static::KEY_WATCHES);
        $this->assertSame('https://placehold.co/800x600.png?text=Watches+All+L1', $watchesImageUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US][1], 'Default images fill the set of every locale without own images');
        $this->assertSame('https://placehold.co/800x600.png?text=Watches+All+L1', $watchesImageUrls[ProductExperienceManagementBusinessTester::LOCALE_DE_DE][1]);
        $this->assertCount(2, $this->tester->findCategoryByKey(static::KEY_WATCHES)?->getNodeCollection()?->getNodes() ?? [], 'an additional parent creates a second node');
        $this->assertSame('Outdoor watches, last row', $this->tester->findCategoryName(static::KEY_WATCHES, ProductExperienceManagementBusinessTester::LOCALE_EN_US), 'row 8 repeats the key of row 7, the last row wins');
        $this->assertSame('Outdoor-Uhren', $this->tester->findCategoryName(static::KEY_WATCHES, ProductExperienceManagementBusinessTester::LOCALE_DE_DE), 'the empty cells of row 8 keep the values of row 7');
    }

    public function testTheNextBatchSeesTheCategoriesOfTheEarlierBatchAfterTheCacheReset(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $steps = $this->tester->getBusinessFactory()->createCategoryImportSteps();
        $firstBatch = array_slice($rows, 0, 2, true);
        $secondBatch = array_slice($rows, 2, null, true);

        // Act
        $errorsOfFirstBatch = $this->runStepsForBatch($steps, $firstBatch, $propertyNamesInFile);
        $errorsOfSecondBatch = $this->runStepsForBatch($steps, $secondBatch, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsOfFirstBatch);
        $this->assertSame([], $errorsOfSecondBatch);
        $this->assertSame(static::KEY_OUTDOOR, $this->tester->findParentCategoryKey(static::KEY_TENTS));
        $this->assertCount(2, $this->tester->findCategoryByKey(static::KEY_WATCHES)?->getNodeCollection()?->getNodes() ?? []);
    }

    public function testASecondImportUpdatesTheCategoryAndKeepsTheValuesOfMissingColumns(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $oldTentsUrl = $this->tester->findCategoryNodeUrls(static::KEY_TENTS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US];
        $oldCampingTentsUrl = $this->tester->findCategoryNodeUrls(static::KEY_CAMPING_TENTS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US];
        $updateRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => strtoupper(static::KEY_TENTS),
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => static::KEY_CAMPAIGNS,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Tents on sale',
                ProductExperienceManagementBusinessTester::COLUMN_IS_ACTIVE => 'yes',
            ]),
            3 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_TENTS,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Tents on sale, last row',
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($updateRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertPublishEvents([CategoryEvents::CATEGORY_NODE_PUBLISH, CategoryEvents::CATEGORY_TREE_PUBLISH, UrlEvents::URL_PUBLISH, UrlEvents::ENTITY_SPY_URL_REDIRECT_CREATE, UrlEvents::ENTITY_SPY_URL_REDIRECT_UPDATE], 'a move publishes the nodes, the tree, the URLs, the redirects of the old URLs and the redirect of row 2 retargeted by row 3');
        $this->assertSame(static::KEY_CAMPAIGNS, $this->tester->findParentCategoryKey(static::KEY_TENTS), 'a changed parent moves the category');
        $this->assertSame('Tents on sale, last row', $this->tester->findCategoryName(static::KEY_TENTS, ProductExperienceManagementBusinessTester::LOCALE_EN_US), 'row 3 repeats the key of row 2, the last row wins');
        $this->assertSame('Zelte', $this->tester->findCategoryName(static::KEY_TENTS, ProductExperienceManagementBusinessTester::LOCALE_DE_DE), 'a missing name column keeps the name');
        $this->assertSame('Tents for every trip', $this->findMetaTitle(static::KEY_TENTS), 'a missing meta column keeps the value');
        $this->assertTrue($this->tester->findCategoryByKey(static::KEY_TENTS)?->getIsActive());
        $this->assertSame([ProductExperienceManagementBusinessTester::STORE_AT, ProductExperienceManagementBusinessTester::STORE_DE], $this->tester->findCategoryStoreNames(static::KEY_TENTS), 'a missing stores column keeps the assignment');
        $this->assertSame('https://placehold.co/800x600.png?text=Tents+EN+L1', $this->tester->findCategoryLargeImageUrls(static::KEY_TENTS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US][1], 'missing image columns keep the images');
        $this->assertSame(static::KEY_TENTS, $this->tester->findParentCategoryKey(static::KEY_CAMPING_TENTS), 'the subtree moves with the category');
        $campaignsUrl = $this->tester->findCategoryNodeUrls(static::KEY_CAMPAIGNS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US];
        $this->assertSame($campaignsUrl . '/tents-on-sale,-last-row', $this->tester->findCategoryNodeUrls(static::KEY_TENTS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'the URL follows the new parent and the new name');
        $this->assertSame($campaignsUrl . '/tents-on-sale,-last-row/camping-tents', $this->tester->findCategoryNodeUrls(static::KEY_CAMPING_TENTS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'the URLs of the subtree follow the move');
        $this->assertSame($campaignsUrl . '/tents-on-sale,-last-row', $this->tester->findRedirectTargetUrl($oldTentsUrl), 'the old URL redirects to the new one, as in the Back Office');
        $this->assertSame($campaignsUrl . '/tents-on-sale,-last-row/camping-tents', $this->tester->findRedirectTargetUrl($oldCampingTentsUrl), 'the old URL of the subtree redirects too');
        $this->assertSame([static::KEY_ROOT, static::KEY_CAMPAIGNS, static::KEY_TENTS], array_slice($this->tester->findAscendantCategoryKeys(static::KEY_CAMPING_TENTS), -3), 'the closure table of the subtree follows the move');
        $this->assertNotContains(static::KEY_OUTDOOR, $this->tester->findAscendantCategoryKeys(static::KEY_CAMPING_TENTS), 'the former ancestors are gone from the closure table');
    }

    public function testEmptyCellsClearTheOptionalValuesAndTheStoresAndAnEmptyRequiredCellIsAnError(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $newCategoryKey = $this->tester->generateCategoryKey('without-stores');
        $updateRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_WATCHES,
                ProductExperienceManagementBusinessTester::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES => '',
                ProductExperienceManagementBusinessTester::COLUMN_META_TITLE_EN_US => '',
                ProductExperienceManagementBusinessTester::COLUMN_STORES => '',
            ]),
            3 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_TENTS,
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => '',
                ProductExperienceManagementBusinessTester::COLUMN_TEMPLATE => '',
                ProductExperienceManagementBusinessTester::COLUMN_IS_ACTIVE => '',
                ProductExperienceManagementBusinessTester::COLUMN_SORT_ORDER => '',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => '',
            ]),
            4 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $newCategoryKey,
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => static::KEY_OUTDOOR,
                ProductExperienceManagementBusinessTester::COLUMN_STORES => '',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Without stores',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => 'Ohne Shops',
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($updateRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([3], array_keys($errorsByRow));
        $this->assertCount(5, $errorsByRow[3], 'the parent, the template, the active flag, the sort order and the name cannot be emptied');
        $watchesCategoryTransfer = $this->tester->findCategoryByKey(static::KEY_WATCHES);
        $this->assertNotNull($watchesCategoryTransfer);
        $this->assertSame([], $this->tester->findExtraCategoryNodeIds(static::KEY_WATCHES), 'an empty additional parents cell removes the additional parents');
        $this->assertNull($this->findMetaTitle(static::KEY_WATCHES), 'an empty meta cell clears the value');
        $this->assertSame([], $this->tester->findCategoryStoreNames(static::KEY_WATCHES), 'an empty stores cell removes the stores as the Back Office does');
        $this->assertSame([], $this->tester->findCategoryStoreNames($newCategoryKey), 'a new category with an empty stores cell gets no stores');
        $this->assertSame('Tents', $this->tester->findCategoryName(static::KEY_TENTS, ProductExperienceManagementBusinessTester::LOCALE_EN_US), 'a rejected row writes nothing');
    }

    public function testEmptyImageCellsOfALocaleClearItsImagesAndKeepTheOtherLocales(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $updateRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_OUTDOOR,
                ProductExperienceManagementBusinessTester::COLUMN_IMAGE_SMALL_EN_US_1 => '',
                ProductExperienceManagementBusinessTester::COLUMN_IMAGE_LARGE_EN_US_1 => '',
                ProductExperienceManagementBusinessTester::COLUMN_IMAGE_LARGE_DEFAULT_1 => '',
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($updateRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $imageUrls = $this->tester->findCategoryLargeImageUrls(static::KEY_OUTDOOR);
        $this->assertSame([], $imageUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US] ?? [], 'empty image cells of a locale clear its images');
        $this->assertSame('https://placehold.co/800x600.png?text=Outdoor+DE+L1', $imageUrls[ProductExperienceManagementBusinessTester::LOCALE_DE_DE][1], 'a locale without columns in the file keeps its images');
    }

    public function testRemovingAnAdditionalParentUnpublishesItsNodeAndUrlsAndAStoreChangePublishesTheTree(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $extraNodeIds = $this->tester->findExtraCategoryNodeIds(static::KEY_WATCHES);
        $extraUrlIds = $this->tester->findUrlIdsOfCategoryNodes($extraNodeIds);
        $updateRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_WATCHES,
                ProductExperienceManagementBusinessTester::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES => static::KEY_TENTS,
                ProductExperienceManagementBusinessTester::COLUMN_STORES => ProductExperienceManagementBusinessTester::STORE_DE,
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($updateRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow);
        $this->assertCount(1, $extraNodeIds, 'the fixture hangs watches under campaigns as an additional parent');
        $this->assertSame($extraNodeIds, $this->publishedEntityIdsByEventName[CategoryEvents::CATEGORY_NODE_UNPUBLISH] ?? [], 'the node under the dropped additional parent is unpublished');
        $this->assertEqualsCanonicalizing($extraUrlIds, $this->publishedEntityIdsByEventName[UrlEvents::URL_UNPUBLISH] ?? [], 'its URLs are unpublished');
        $this->assertCount(1, $this->tester->findExtraCategoryNodeIds(static::KEY_WATCHES), 'one node under the new additional parent is left');
        $this->assertNotContains($extraNodeIds[0], $this->tester->findExtraCategoryNodeIds(static::KEY_WATCHES), 'the node under the dropped additional parent is gone');
        $this->assertContains($this->tester->findCategoryByKey(static::KEY_WATCHES)?->getIdCategory(), $this->publishedEntityIdsByEventName[CategoryEvents::CATEGORY_TREE_PUBLISH] ?? [], 'every written category publishes the tree');
        $this->assertSame([ProductExperienceManagementBusinessTester::STORE_DE], $this->tester->findCategoryStoreNames(static::KEY_WATCHES));
    }

    public function testAChildCreatedAfterItsParentWasUpdatedWithoutAStoresColumnInheritsTheStoredStores(): void
    {
        // Arrange
        $parentKey = $this->tester->haveCategoryWithStores([ProductExperienceManagementBusinessTester::STORE_DE, ProductExperienceManagementBusinessTester::STORE_AT])->getCategoryKeyOrFail();
        $childKey = $this->tester->generateCategoryKey('child');
        $rows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $parentKey,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Renamed parent',
            ]),
            3 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $childKey,
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => $parentKey,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Child',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => 'Kind',
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($rows, ProductExperienceManagementBusinessTester::CATEGORY_CSV_PROPERTY_NAMES_IN_FILE);

        // Assert
        $this->assertSame([], $errorsByRow, implode("\n", array_map(static fn (array $messages): string => implode(' | ', $messages), $errorsByRow)));
        $this->assertSame([ProductExperienceManagementBusinessTester::STORE_AT, ProductExperienceManagementBusinessTester::STORE_DE], $this->tester->findCategoryStoreNames($parentKey), 'a missing stores column keeps the stores of the parent');
        $this->assertSame([ProductExperienceManagementBusinessTester::STORE_AT, ProductExperienceManagementBusinessTester::STORE_DE], $this->tester->findCategoryStoreNames($childKey), 'the child inherits the stores the parent keeps');
    }

    public function testRejectsARowWhoseUrlAnotherPageHoldsBeforeWritingIt(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $clashKey = $this->tester->generateCategoryKey('clash');
        $freeKey = $this->tester->generateCategoryKey('free');
        $usedUrl = $this->tester->findCategoryNodeUrls(static::KEY_WATCHES)[ProductExperienceManagementBusinessTester::LOCALE_EN_US] . '/clash';
        $this->tester->haveUrlOfAnotherPage($usedUrl, ProductExperienceManagementBusinessTester::LOCALE_EN_US);
        $newRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $clashKey,
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => static::KEY_WATCHES,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Clash',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => 'Kollision',
            ]),
            3 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $freeKey,
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => static::KEY_WATCHES,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Free',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => 'Frei',
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($newRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([2], array_keys($errorsByRow), implode("\n", array_map(static fn (array $messages): string => implode(' | ', $messages), $errorsByRow)));
        $this->assertStringContainsString(sprintf("its URL '%s' is already used by another page", $usedUrl), $errorsByRow[2][0]);
        $this->assertNull($this->tester->findCategoryByKey($clashKey), 'the rejected row wrote nothing');
        $this->assertNotNull($this->tester->findCategoryByKey($freeKey), 'the other row of the batch is written');
    }

    public function testRejectsARenameThatGivesADescendantAUrlAnotherPageHolds(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $outdoorUrl = $this->tester->findCategoryNodeUrls(static::KEY_OUTDOOR)[ProductExperienceManagementBusinessTester::LOCALE_EN_US];
        $usedUrl = dirname($outdoorUrl) . '/renamed/tents';
        $this->tester->haveUrlOfAnotherPage($usedUrl, ProductExperienceManagementBusinessTester::LOCALE_EN_US);
        $renameRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_OUTDOOR,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Renamed',
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($renameRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([2], array_keys($errorsByRow), implode("\n", array_map(static fn (array $messages): string => implode(' | ', $messages), $errorsByRow)));
        $this->assertStringContainsString(sprintf("its URL '%s' is already used by another page", $usedUrl), $errorsByRow[2][0]);
        $this->assertSame($outdoorUrl, $this->tester->findCategoryNodeUrls(static::KEY_OUTDOOR)[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'the category keeps its URL');
    }

    public function testMovesTheChildrenOfARemovedAdditionalParentNodeUnderItsParent(): void
    {
        // Arrange
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_EXAMPLE);
        $this->runImport($rows, $propertyNamesInFile);
        $idExtraNode = $this->tester->findExtraCategoryNodeIds(static::KEY_WATCHES)[0];
        $childUnderExtraNodeKey = $this->tester->haveLocalizedCategory(['parentCategoryNode' => (new NodeTransfer())->setIdCategoryNode($idExtraNode)])->getCategoryKeyOrFail();
        $updateRows = [
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => static::KEY_WATCHES,
                ProductExperienceManagementBusinessTester::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES => static::KEY_TENTS,
            ]),
        ];

        // Act
        $errorsByRow = $this->runImport($updateRows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow, implode("\n", array_map(static fn (array $messages): string => implode(' | ', $messages), $errorsByRow)));
        $this->assertSame(static::KEY_CAMPAIGNS, $this->tester->findParentCategoryKey($childUnderExtraNodeKey), 'the child moved under the parent of the removed node');
        $childUrls = $this->tester->findCategoryNodeUrls($childUnderExtraNodeKey);
        $this->assertStringStartsWith($this->tester->findCategoryNodeUrls(static::KEY_CAMPAIGNS)[ProductExperienceManagementBusinessTester::LOCALE_EN_US] . '/', $childUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'the URL of the moved child follows its new parent');
        $this->assertContains($idExtraNode, $this->publishedEntityIdsByEventName[CategoryEvents::CATEGORY_NODE_UNPUBLISH] ?? [], 'the removed node is unpublished');
        $this->assertNotContains($this->tester->findCategoryByKey($childUnderExtraNodeKey)?->getCategoryNode()?->getIdCategoryNode(), $this->publishedEntityIdsByEventName[CategoryEvents::CATEGORY_NODE_UNPUBLISH] ?? [], 'the moved child is not unpublished');
        $this->assertContains($this->tester->findCategoryByKey($childUnderExtraNodeKey)?->getCategoryNode()?->getIdCategoryNode(), $this->publishedEntityIdsByEventName[CategoryEvents::CATEGORY_NODE_PUBLISH] ?? [], 'the moved child is published');
    }

    public function testKeepsTheSegmentsAboveANamelessNodeWhenTheSubtreeIsResynced(): void
    {
        // Arrange
        $grandparentKey = $this->tester->haveCategoryWithStores([ProductExperienceManagementBusinessTester::STORE_DE])->getCategoryKeyOrFail();
        $namelessParentKey = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $this->tester->findCategoryByKey($grandparentKey)?->getCategoryNode()])->getCategoryKeyOrFail();
        $this->tester->removeCategoryNameAndUrlInLocale($namelessParentKey, ProductExperienceManagementBusinessTester::LOCALE_DE_DE);
        $childKey = $this->tester->generateCategoryKey('child');
        $this->runImport([
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $childKey,
                ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => $namelessParentKey,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Child',
                ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => 'Kind',
            ]),
        ], ProductExperienceManagementBusinessTester::CATEGORY_CSV_PROPERTY_NAMES_IN_FILE);
        $grandparentDeUrl = $this->tester->findCategoryNodeUrls($grandparentKey)[ProductExperienceManagementBusinessTester::LOCALE_DE_DE];

        // Act
        $errorsByRow = $this->runImport([
            2 => $this->tester->buildCategoryRow([
                ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $grandparentKey,
                ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => 'Renamed grandparent',
            ]),
        ], ProductExperienceManagementBusinessTester::CATEGORY_CSV_PROPERTY_NAMES_IN_FILE);

        // Assert
        $this->assertSame([], $errorsByRow, implode("\n", array_map(static fn (array $messages): string => implode(' | ', $messages), $errorsByRow)));
        $childUrls = $this->tester->findCategoryNodeUrls($childKey);
        $this->assertSame($this->tester->findCategoryNodeUrls($namelessParentKey)[ProductExperienceManagementBusinessTester::LOCALE_EN_US] . '/child', $childUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US], 'in a locale every node is named in, the child path has every segment');
        $this->assertStringContainsString('/renamed-grandparent/', $childUrls[ProductExperienceManagementBusinessTester::LOCALE_EN_US]);
        $this->assertSame($this->prefixUrl('/de', $grandparentDeUrl) . '/kind', $childUrls[ProductExperienceManagementBusinessTester::LOCALE_DE_DE], 'the nameless parent is skipped, the segment of the renamed grandparent stays');
        $this->assertArrayNotHasKey(ProductExperienceManagementBusinessTester::LOCALE_DE_DE, $this->tester->findCategoryNodeUrls($namelessParentKey), 'a node without a name in a locale gets no URL in it');
    }

    public function testGivesAUrlToANodeNamedInALocaleNoAncestorIsNamedIn(): void
    {
        // Arrange
        $parentCategoryTransfer = $this->tester->haveLocalizedCategory();
        $childCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $parentCategoryTransfer->getCategoryNode()]);
        $this->tester->haveCategoryNameInLocale($childCategoryTransfer->getCategoryKeyOrFail(), 'fr_FR', 'Enfant unique');

        // Act
        $this->tester->getBusinessFactory()->createCategoryUrlWriter()->syncUrlsOfSubtrees([$parentCategoryTransfer->getCategoryNodeOrFail()->getIdCategoryNodeOrFail()], new ImportStepResponseTransfer());

        // Assert
        $this->assertSame('/fr/enfant-unique', $this->tester->findCategoryNodeUrls($childCategoryTransfer->getCategoryKeyOrFail())['fr_FR'] ?? null);
    }

    public function testRejectsEveryInvalidRowOfTheNegativeExampleFileAndWritesNothingForIt(): void
    {
        // Arrange
        $this->tester->haveRootCategory();
        [$rows, $propertyNamesInFile] = $this->loadFixtureUnderAShopCategory(static::FIXTURE_NEGATIVE_EXAMPLE);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame(array_keys($this->getExpectedErrorFragmentsByRow()), array_keys($errorsByRow), implode("\n", array_map(static fn (array $messages): string => implode(' | ', $messages), $errorsByRow)));

        foreach ($this->getExpectedErrorFragmentsByRow() as $rowNumber => $expectedErrorFragment) {
            $this->assertStringContainsString($expectedErrorFragment, implode("\n", $errorsByRow[$rowNumber]), sprintf('row %d', $rowNumber));
        }

        $this->assertCount(5, $errorsByRow[19], 'every error of a row is reported: ' . implode(' | ', $errorsByRow[19]));
        $this->assertCount(2, $errorsByRow[15], 'one error per missing locale name: ' . implode(' | ', $errorsByRow[15]));
        $this->assertNotNull($this->tester->findCategoryByKey('csv-neg-valid'));
        $this->assertNull($this->tester->findCategoryByKey('csv-neg-orphan'));
        $this->assertNull($this->tester->findCategoryByKey('csv-neg-no-name'));
    }

    /**
     * @return array<int, string>
     */
    protected function getExpectedErrorFragmentsByRow(): array
    {
        return [
            5 => "Column 'Category Code' has no value for this row. This column cannot be empty, provide a value and try again.",
            6 => "The value 'no-such-category' in field 'Parent Category Code' is not valid because the category does not exist",
            7 => "The value 'csv-neg-orphan' in field 'Parent Category Code' is not valid because the category does not exist",
            8 => "the store 'XX' does not exist",
            9 => "the parent category 'csv-neg-de-only' is not assigned to the store 'AT'",
            10 => "The value 'Catalog (old)' in field 'Template' is not valid because the template does not exist",
            11 => "The value 'maybe' in field 'Active' is not valid because it is not a flag",
            12 => "The value 'first' in field 'Sort Order' is not valid because it is not a whole number",
            13 => "The value 'csv-neg-valid=top' in field 'Additional Parent Category Codes' is not valid because the category does not exist",
            14 => "The value 'no-such-category' in field 'Additional Parent Category Codes' is not valid because the category does not exist",
            15 => 'a new category needs a name in every locale',
            16 => 'an earlier row of this batch imports a category with this name on the same level',
            17 => "The value 'www.example.com/qa.jpg' in field 'Image Large (EN-US-1)' is not valid because it is not a URL",
            18 => "The value '' in field 'Parent Category Code' is not valid because the shop allows one root category and already has",
            19 => "the store 'XX' does not exist",
        ];
    }

    protected function prefixUrl(string $prefix, string $url): string
    {
        return str_starts_with($url, $prefix . '/') ? $url : $prefix . $url;
    }

    /**
     * @param array<string> $expectedEventNames
     */
    protected function assertPublishEvents(array $expectedEventNames, string $message): void
    {
        $eventNames = array_keys($this->publishedEntityIdsByEventName);
        sort($eventNames);
        sort($expectedEventNames);
        $this->assertSame($expectedEventNames, $eventNames, $message);
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<int, array<string>>
     */
    protected function runStepsForBatch(array $steps, array $rows, array $propertyNamesInFile): array
    {
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest($rows, $propertyNamesInFile);
        $errorsByRow = [];
        $this->publishedEntityIdsByEventName = [];

        foreach ($steps as $step) {
            $importStepResponseTransfer = $step->executeBatch($importStepRequestTransfer);

            foreach ($importStepResponseTransfer->getErrors() as $importStepErrorTransfer) {
                $errorsByRow[$importStepErrorTransfer->getCsvRowNumberOrFail()][] = $importStepErrorTransfer->getErrorMessageOrFail();
            }

            foreach ($importStepResponseTransfer->getPublishEvents() as $importPublishEventTransfer) {
                $this->publishedEntityIdsByEventName[$importPublishEventTransfer->getEventNameOrFail()][] = $importPublishEventTransfer->getEntityIdOrFail();
            }
        }

        foreach ($steps as $step) {
            if ($step instanceof CacheResettableImportStepInterface) {
                $step->resetCache();
            }
        }

        return $errorsByRow;
    }

    /**
     * @return array{0: array<int, array<string, string>>, 1: array<string, string>, 2: string} Rows, property names in file, parent key
     */
    protected function loadFixtureUnderAShopCategory(string $fixture): array
    {
        [$rows, $propertyNamesInFile] = $this->tester->loadCategoryFixture($fixture);
        $shopParentKey = $this->tester->haveCategoryWithStores([ProductExperienceManagementBusinessTester::STORE_DE, ProductExperienceManagementBusinessTester::STORE_AT])->getCategoryKeyOrFail();
        $rows[2][ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE] = $shopParentKey;

        return [$rows, $propertyNamesInFile, $shopParentKey];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<int, array<string>> Row number => error messages
     */
    protected function runImport(array $rows, array $propertyNamesInFile): array
    {
        $errorsByRow = $this->runStepsForBatch($this->tester->getBusinessFactory()->createCategoryImportSteps(), $rows, $propertyNamesInFile);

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
}
