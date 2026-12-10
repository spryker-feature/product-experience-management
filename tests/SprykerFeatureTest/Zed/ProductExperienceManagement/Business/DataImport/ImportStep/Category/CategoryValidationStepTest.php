<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group Category
 * @group CategoryValidationStepTest
 * Add your own group annotations below this line
 */
class CategoryValidationStepTest extends Unit
{
    protected const string TEMPLATE_RENAMED = 'Catalog (renamed)';

    protected ProductExperienceManagementBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setUpCategoryImportDependencies();
    }

    public function testKeepsAParentAndItsChildDefinedAboveInTheFile(): void
    {
        // Arrange
        $parentKey = $this->tester->generateCategoryKey('parent');
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentKey, $this->haveShopParentKey(), 'Parent', 'Elternteil', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE;AT']),
            3 => $this->buildRow($this->tester->generateCategoryKey('child'), $parentKey, 'Child', 'Kind', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE']),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertTrue($response->getIsSuccessful(), $this->describeErrors($response));
        $this->assertSame([2, 3], array_keys($importStepRequestTransfer->getRows()));
    }

    /**
     * @dataProvider rejectedRowDataProvider
     *
     * @param array<string, string> $cells
     */
    public function testRejectsTheRow(array $cells, string $expectedErrorFragment): void
    {
        // Arrange
        $parentKey = $this->tester->generateCategoryKey('parent');
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentKey, $this->haveShopParentKey(), 'Parent', 'Elternteil', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE']),
            3 => $this->buildRow($this->tester->generateCategoryKey('child'), $parentKey, 'Child', 'Kind', $cells),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame([3], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString($expectedErrorFragment, (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertSame([2], array_keys($importStepRequestTransfer->getRows()));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function rejectedRowDataProvider(): array
    {
        return [
            'empty key' => [[ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => ' '], "Column 'Category Code' has no value for this row. This column cannot be empty, provide a value and try again."],
            'unknown parent' => [[ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => 'no-such-category'], "The value 'no-such-category' in field 'Parent Category Code' is not valid because the category does not exist in the shop or above in the file"],
            'unknown store' => [[ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE;XX'], "is not valid because the store 'XX' does not exist"],
            'store the parent does not have' => [[ProductExperienceManagementBusinessTester::COLUMN_STORES => 'AT'], "is not assigned to the store 'AT'"],
            'unknown template' => [[ProductExperienceManagementBusinessTester::COLUMN_TEMPLATE => 'Catalog (old)'], "The value 'Catalog (old)' in field 'Template' is not valid because the template does not exist"],
            'empty template' => [[ProductExperienceManagementBusinessTester::COLUMN_TEMPLATE => ''], "Column 'Template' has no value for this row. Provide a value and try again. Supported values are: " . CategoryReaderInterface::CATEGORY_TEMPLATE_DEFAULT],
            'flag that is not yes or no' => [[ProductExperienceManagementBusinessTester::COLUMN_IS_ACTIVE => 'maybe'], "The value 'maybe' in field 'Active' is not valid because it is not a flag. Expected: yes or no"],
            'empty flag' => [[ProductExperienceManagementBusinessTester::COLUMN_IS_ACTIVE => ''], "Column 'Active' has no value for this row. This column cannot be empty"],
            'empty sort order' => [[ProductExperienceManagementBusinessTester::COLUMN_SORT_ORDER => ''], "Column 'Sort Order' has no value for this row. This column cannot be empty"],
            'sort order that is not a number' => [[ProductExperienceManagementBusinessTester::COLUMN_SORT_ORDER => 'first'], "The value 'first' in field 'Sort Order' is not valid because it is not a whole number"],
            'unknown additional parent' => [[ProductExperienceManagementBusinessTester::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES => 'no-such-category'], "The value 'no-such-category' in field 'Additional Parent Category Codes' is not valid because the category does not exist"],
            'new category without a name in one locale' => [[ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => ''], "The value '' in field 'Name (DE-DE)' is not valid because a new category needs a name in every locale"],
            'invalid image url' => [[ProductExperienceManagementBusinessTester::COLUMN_IMAGE_LARGE_EN_US_1 => 'www.example.com/qa.jpg'], "The value 'www.example.com/qa.jpg' in field 'Image Large (EN-US-1)' is not valid because it is not a URL"],
        ];
    }

    public function testRejectsANewCategoryWithoutATemplateWhenTheShopHasNoDefaultTemplate(): void
    {
        // Arrange
        $shopParentKey = $this->haveShopParentKey();
        $this->tester->renameCategoryTemplate(CategoryReaderInterface::CATEGORY_TEMPLATE_DEFAULT, static::TEMPLATE_RENAMED);
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($this->tester->generateCategoryKey('no-template'), $shopParentKey, 'No template', 'Ohne Vorlage'),
            3 => $this->buildRow($this->tester->generateCategoryKey('with-template'), $shopParentKey, 'With template', 'Mit Vorlage', [ProductExperienceManagementBusinessTester::COLUMN_TEMPLATE => static::TEMPLATE_RENAMED]),
            4 => $this->buildRow($shopParentKey, '', '', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([2], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString(sprintf("The value '' in field 'Template' is not valid because the shop has no default template '%s'", CategoryReaderInterface::CATEGORY_TEMPLATE_DEFAULT), (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertSame([3, 4], array_keys($importStepRequestTransfer->getRows()), 'an explicit template and an existing category without a template cell pass');
    }

    public function testKeepsARepeatedKeyAsAnUpdateOfItsEarlierRowAndRejectsASiblingWithTheSameName(): void
    {
        // Arrange
        $parentKey = $this->tester->generateCategoryKey('parent');
        $childKey = $this->tester->generateCategoryKey('child');
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentKey, $this->haveShopParentKey(), 'Parent', 'Elternteil'),
            3 => $this->buildRow($childKey, $parentKey, 'Child', 'Kind'),
            4 => $this->buildRow(strtoupper($childKey), '', '', 'Kind nochmal'),
            5 => $this->buildRow($this->tester->generateCategoryKey('sibling'), $parentKey, 'Child', 'Anderes Kind'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([5], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString("The value 'Child' in field 'Name (EN-US)' is not valid because an earlier row of this batch imports a category with this name on the same level", (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertSame([2, 3, 4], array_keys($importStepRequestTransfer->getRows()), 'row 4 repeats the key of row 3 in another case, its empty parent and name cells keep the values of row 3 and the row passes as an update');
    }

    public function testRenamingTwoCategoriesUnderDifferentShopParentsToTheSameNameInOneBatchIsNotASiblingConflict(): void
    {
        // Arrange
        $menCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $this->tester->haveLocalizedCategory()->getCategoryNode()]);
        $womenCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $this->tester->haveLocalizedCategory()->getCategoryNode()]);
        $sharedParentCategoryTransfer = $this->tester->haveLocalizedCategory();
        $firstSiblingCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $sharedParentCategoryTransfer->getCategoryNode()]);
        $secondSiblingCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $sharedParentCategoryTransfer->getCategoryNode()]);
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($menCategoryTransfer->getCategoryKeyOrFail(), '', 'Accessories', ''),
            3 => $this->buildRow($womenCategoryTransfer->getCategoryKeyOrFail(), '', 'Accessories', ''),
            4 => $this->buildRow($firstSiblingCategoryTransfer->getCategoryKeyOrFail(), '', 'Sale', ''),
            5 => $this->buildRow($secondSiblingCategoryTransfer->getCategoryKeyOrFail(), '', 'Sale', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([5], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString('an earlier row of this batch imports a category with this name on the same level', (string)$response->getErrors()->offsetGet(0)->getErrorMessage(), 'the two siblings under one shop parent still conflict');
        $this->assertSame([2, 3, 4], array_keys($importStepRequestTransfer->getRows()), 'the categories under different shop parents may share the name');
    }

    public function testRejectsASecondRootAndARootMovedUnderAParentButKeepsTheRootWithAnEmptyParent(): void
    {
        // Arrange
        $rootKey = $this->tester->haveRootCategory()->getCategoryKeyOrFail();
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($this->tester->generateCategoryKey('second-root'), '', 'Second root', 'Zweite Wurzel'),
            3 => $this->buildRow($rootKey, $this->haveShopParentKey(), '', ''),
            4 => $this->buildRow($rootKey, '', '', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([2, 3], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString("The value '' in field 'Parent Category Code' is not valid because the shop allows one root category and already has", (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringContainsString('a root category cannot be moved under a parent category', (string)$response->getErrors()->offsetGet(1)->getErrorMessage());
        $this->assertSame([4], array_keys($importStepRequestTransfer->getRows()), 'an empty parent keeps the root as it is');
    }

    public function testRejectsAParentThatWouldCreateACycleAndANameUsedOnTheSameLevelInTheShop(): void
    {
        // Arrange
        $parentCategoryTransfer = $this->tester->haveLocalizedCategory();
        $childCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $parentCategoryTransfer->getCategoryNode()]);
        $parentName = $this->tester->findCategoryName($parentCategoryTransfer->getCategoryKeyOrFail(), ProductExperienceManagementBusinessTester::LOCALE_EN_US);
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentCategoryTransfer->getCategoryKeyOrFail(), $childCategoryTransfer->getCategoryKeyOrFail(), '', ''),
            3 => $this->buildRow($this->tester->generateCategoryKey('twin'), $this->tester->findParentCategoryKey($parentCategoryTransfer->getCategoryKeyOrFail()) ?? '', (string)$parentName, 'Zwilling'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([2, 3], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString('is a descendant of the category, which would create a cycle', (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringContainsString('another category on the same level already has this name', (string)$response->getErrors()->offsetGet(1)->getErrorMessage());
    }

    public function testRejectsACycleThroughACategoryAnEarlierRowUpdatesWithoutMovingIt(): void
    {
        // Arrange
        $topCategoryTransfer = $this->tester->haveLocalizedCategory();
        $middleCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $topCategoryTransfer->getCategoryNode()]);
        $childCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $topCategoryTransfer->getCategoryNode()]);
        $grandchildCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $middleCategoryTransfer->getCategoryNode()]);
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($childCategoryTransfer->getCategoryKeyOrFail(), '', 'Renamed child', ''),
            3 => $this->buildRow($topCategoryTransfer->getCategoryKeyOrFail(), $childCategoryTransfer->getCategoryKeyOrFail(), '', ''),
            4 => $this->buildRow($grandchildCategoryTransfer->getCategoryKeyOrFail(), '', 'Renamed grandchild', ''),
            5 => $this->buildRow($topCategoryTransfer->getCategoryKeyOrFail(), $grandchildCategoryTransfer->getCategoryKeyOrFail(), '', ''),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([3, 5], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString('is a descendant of the category, which would create a cycle', (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringContainsString('is a descendant of the category, which would create a cycle', (string)$response->getErrors()->offsetGet(1)->getErrorMessage());
    }

    public function testChecksACycleAgainstTheParentsTheEarlierRowsSet(): void
    {
        // Arrange
        $shopParentCategoryTransfer = $this->tester->haveLocalizedCategory();
        $firstCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $shopParentCategoryTransfer->getCategoryNode()]);
        $secondCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $shopParentCategoryTransfer->getCategoryNode()]);
        $childOfSecondCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $secondCategoryTransfer->getCategoryNode()]);
        $cycleRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($secondCategoryTransfer->getCategoryKeyOrFail(), $firstCategoryTransfer->getCategoryKeyOrFail(), '', ''),
            3 => $this->buildRow($firstCategoryTransfer->getCategoryKeyOrFail(), $childOfSecondCategoryTransfer->getCategoryKeyOrFail(), '', ''),
        ]);
        $validMoveRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($childOfSecondCategoryTransfer->getCategoryKeyOrFail(), $firstCategoryTransfer->getCategoryKeyOrFail(), '', ''),
            3 => $this->buildRow($secondCategoryTransfer->getCategoryKeyOrFail(), $childOfSecondCategoryTransfer->getCategoryKeyOrFail(), '', ''),
        ]);

        // Act
        $cycleResponse = $this->executeStep($cycleRequestTransfer);
        $validMoveResponse = $this->executeStep($validMoveRequestTransfer);

        // Assert
        $this->assertSame([3], $this->getErrorRowNumbers($cycleResponse), $this->describeErrors($cycleResponse));
        $this->assertStringContainsString('is a descendant of the category, which would create a cycle', (string)$cycleResponse->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertSame([], $this->getErrorRowNumbers($validMoveResponse), 'the child left the subtree in row 2, so the category can move under it: ' . $this->describeErrors($validMoveResponse));
    }

    public function testChecksTheStoresAgainstTheParentTheCategoryKeepsWhenTheParentCellIsEmpty(): void
    {
        // Arrange
        $germanParentCategoryTransfer = $this->tester->haveCategoryWithStores([ProductExperienceManagementBusinessTester::STORE_DE]);
        $childCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $germanParentCategoryTransfer->getCategoryNode()]);
        $movedCategoryKey = $this->haveShopParentKey();
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($childCategoryTransfer->getCategoryKeyOrFail(), '', '', '', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE;AT']),
            3 => $this->buildRow($movedCategoryKey, $germanParentCategoryTransfer->getCategoryKeyOrFail(), '', '', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE']),
            4 => $this->buildRow($movedCategoryKey, '', '', '', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'AT']),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([2, 4], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString(sprintf("the parent category '%s' is not assigned to the store 'AT'", $germanParentCategoryTransfer->getCategoryKeyOrFail()), (string)$response->getErrors()->offsetGet(0)->getErrorMessage(), 'the parent in the shop, not in the file');
        $this->assertStringContainsString("is not assigned to the store 'AT'", (string)$response->getErrors()->offsetGet(1)->getErrorMessage(), 'the parent an earlier row set');
    }

    public function testChecksTheShopSiblingsOfAnExistingParentThatAnEarlierRowNames(): void
    {
        // Arrange
        $parentCategoryTransfer = $this->tester->haveLocalizedCategory();
        $childCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $parentCategoryTransfer->getCategoryNode()]);
        $movedChildCategoryTransfer = $this->tester->haveLocalizedCategory(['parentCategoryNode' => $parentCategoryTransfer->getCategoryNode()]);
        $childNameEnUs = (string)$this->tester->findCategoryName($childCategoryTransfer->getCategoryKeyOrFail(), ProductExperienceManagementBusinessTester::LOCALE_EN_US);
        $childNameDeDe = (string)$this->tester->findCategoryName($childCategoryTransfer->getCategoryKeyOrFail(), ProductExperienceManagementBusinessTester::LOCALE_DE_DE);
        $movedChildNameEnUs = (string)$this->tester->findCategoryName($movedChildCategoryTransfer->getCategoryKeyOrFail(), ProductExperienceManagementBusinessTester::LOCALE_EN_US);
        $parentKey = $parentCategoryTransfer->getCategoryKeyOrFail();
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentKey, '', '', ''),
            3 => $this->buildRow($this->tester->generateCategoryKey('same-name'), $parentKey, $childNameEnUs, 'Gleicher Name'),
            4 => $this->buildRow($this->tester->generateCategoryKey('other-locale'), $parentKey, $childNameDeDe, 'Andere Sprache'),
            5 => $this->buildRow($movedChildCategoryTransfer->getCategoryKeyOrFail(), $this->haveShopParentKey(), '', ''),
            6 => $this->buildRow($this->tester->generateCategoryKey('free-name'), $parentKey, $movedChildNameEnUs, 'Freier Name'),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([3, 4], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString('another category on the same level already has this name', (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringContainsString('another category on the same level already has this name', (string)$response->getErrors()->offsetGet(1)->getErrorMessage(), 'a name matches the sibling in any locale');
    }

    public function testReportsEveryErrorOfARowAndRejectsTheRowOnce(): void
    {
        // Arrange
        $parentKey = $this->tester->generateCategoryKey('parent');
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentKey, $this->haveShopParentKey(), 'Parent', 'Elternteil', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE']),
            3 => $this->buildRow($this->tester->generateCategoryKey('child'), $parentKey, 'Child', 'Kind', [
                ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE;XX',
                ProductExperienceManagementBusinessTester::COLUMN_TEMPLATE => 'Catalog (old)',
                ProductExperienceManagementBusinessTester::COLUMN_IS_ACTIVE => 'maybe',
                ProductExperienceManagementBusinessTester::COLUMN_SORT_ORDER => 'first',
                ProductExperienceManagementBusinessTester::COLUMN_IMAGE_LARGE_EN_US_1 => 'www.example.com/qa.jpg',
            ]),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([3, 3, 3, 3, 3], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString("the store 'XX' does not exist", (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringContainsString('the template does not exist', (string)$response->getErrors()->offsetGet(1)->getErrorMessage());
        $this->assertStringContainsString('is not a flag', (string)$response->getErrors()->offsetGet(2)->getErrorMessage());
        $this->assertStringContainsString('is not a whole number', (string)$response->getErrors()->offsetGet(3)->getErrorMessage());
        $this->assertStringContainsString('is not a URL', (string)$response->getErrors()->offsetGet(4)->getErrorMessage());
        $this->assertSame([2], array_keys($importStepRequestTransfer->getRows()), 'a row is removed once, whatever the number of its errors');
    }

    public function testSkipsTheChecksThatDependOnARejectedKeyOrParent(): void
    {
        // Arrange
        $parentKey = $this->tester->generateCategoryKey('parent');
        $importStepRequestTransfer = $this->tester->createCategoryImportStepRequest([
            2 => $this->buildRow($parentKey, $this->haveShopParentKey(), 'Parent', 'Elternteil', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'DE']),
            3 => $this->buildRow($this->tester->generateCategoryKey('orphan'), 'no-such-category', 'Orphan', 'Waise', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'AT;XX']),
            4 => $this->buildRow(' ', $parentKey, '', '', [ProductExperienceManagementBusinessTester::COLUMN_STORES => 'AT', ProductExperienceManagementBusinessTester::COLUMN_IS_ACTIVE => 'maybe']),
        ]);

        // Act
        $response = $this->executeStep($importStepRequestTransfer);

        // Assert
        $this->assertSame([3, 3, 4, 4], $this->getErrorRowNumbers($response), $this->describeErrors($response));
        $this->assertStringContainsString("The value 'no-such-category' in field 'Parent Category Code' is not valid because the category does not exist", (string)$response->getErrors()->offsetGet(0)->getErrorMessage());
        $this->assertStringContainsString("the store 'XX' does not exist", (string)$response->getErrors()->offsetGet(1)->getErrorMessage(), 'the stores are still checked for existence, not against the rejected parent');
        $this->assertStringStartsWith("Column 'Category Code' has no value for this row.", (string)$response->getErrors()->offsetGet(2)->getErrorMessage());
        $this->assertStringContainsString('is not a flag', (string)$response->getErrors()->offsetGet(3)->getErrorMessage(), 'the cells are checked, the parent, stores and names that need the key are not');
    }

    /**
     * @param array<string, string> $cells
     *
     * @return array<string, string>
     */
    protected function buildRow(string $categoryKey, string $parentCategoryKey, string $nameEnUs, string $nameDeDe, array $cells = []): array
    {
        return $this->tester->buildCategoryRow($cells + [
            ProductExperienceManagementBusinessTester::COLUMN_CATEGORY_CODE => $categoryKey,
        ] + array_filter([
            ProductExperienceManagementBusinessTester::COLUMN_PARENT_CATEGORY_CODE => $parentCategoryKey,
            ProductExperienceManagementBusinessTester::COLUMN_NAME_EN_US => $nameEnUs,
            ProductExperienceManagementBusinessTester::COLUMN_NAME_DE_DE => $nameDeDe,
        ], static fn (string $cell): bool => $cell !== ''));
    }

    protected function haveShopParentKey(): string
    {
        return $this->tester->haveCategoryWithStores([ProductExperienceManagementBusinessTester::STORE_DE, ProductExperienceManagementBusinessTester::STORE_AT])->getCategoryKeyOrFail();
    }

    protected function executeStep(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        $this->tester->resetCategoryImportCaches();

        return $this->tester->getBusinessFactory()->createCategoryValidationStep()->executeBatch($importStepRequestTransfer);
    }

    /**
     * @return array<int>
     */
    protected function getErrorRowNumbers(ImportStepResponseTransfer $response): array
    {
        $rowNumbers = [];

        foreach ($response->getErrors() as $importStepErrorTransfer) {
            $rowNumbers[] = $importStepErrorTransfer->getCsvRowNumberOrFail();
        }

        return $rowNumbers;
    }

    protected function describeErrors(ImportStepResponseTransfer $response): string
    {
        $messages = [];

        foreach ($response->getErrors() as $importStepErrorTransfer) {
            $messages[] = sprintf('row %d: %s', $importStepErrorTransfer->getCsvRowNumberOrFail(), $importStepErrorTransfer->getErrorMessageOrFail());
        }

        return implode("\n", $messages);
    }
}
