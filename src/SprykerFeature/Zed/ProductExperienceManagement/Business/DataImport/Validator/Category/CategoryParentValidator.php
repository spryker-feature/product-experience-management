<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;

class CategoryParentValidator implements CategoryParentValidatorInterface
{
    public function __construct(
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryTreeResolverInterface $categoryTreeResolver,
        protected CategoryValidationResultBuilderInterface $categoryValidationResultBuilder,
    ) {
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateParents(
        array $row,
        int $rowNumber,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
        array $propertyNamesInFile,
        ?string $rootCategoryKey,
    ): ImportRowValidationCollectionTransfer {
        return $this->categoryValidationResultBuilder->createImportRowValidationCollection(
            $rowNumber,
            $this->findParentErrors($row, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode, $propertyNamesInFile, $rootCategoryKey),
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findParentErrors(
        array $row,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
        array $propertyNamesInFile,
        ?string $rootCategoryKey,
    ): array {
        $parentCategoryKey = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);
        $parentFieldName = $propertyNamesInFile[CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE] ?? CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE;
        $additionalParentsCell = $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES);
        $additionalParentsFieldName = $propertyNamesInFile[CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES] ?? CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES;
        $hasParentColumn = $this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_PARENT_CATEGORY_CODE);
        $parentErrorMessage = $this->findRootError(
            $parentCategoryKey,
            $parentFieldName,
            $categoryKey,
            $categoriesIndexedByKey,
            $validRowsIndexedByKey,
            $rootCategoryKey,
            $hasParentColumn,
        );

        if ($parentErrorMessage === null && $parentCategoryKey !== '') {
            $parentErrorMessage = $this->findSingleParentError($parentCategoryKey, $parentFieldName, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode);
        }

        $errorMessages = $parentErrorMessage === null ? [] : [$parentErrorMessage];

        return [...$errorMessages, ...$this->findAdditionalParentsErrors($additionalParentsCell, $additionalParentsFieldName, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode)];
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     *
     * @return array<string>
     */
    protected function findAdditionalParentsErrors(
        string $additionalParentsCell,
        string $fieldName,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
    ): array {
        $errorMessages = [];

        foreach ($this->categoryRowReader->getCellValues($additionalParentsCell) as $additionalParentKey) {
            $errorMessage = $this->findSingleParentError($additionalParentKey, $fieldName, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode);

            if ($errorMessage !== null) {
                $errorMessages[] = $errorMessage;
            }
        }

        return $errorMessages;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    protected function findRootError(
        string $parentCategoryKey,
        string $fieldName,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        ?string $rootCategoryKey,
        bool $hasParentColumn,
    ): ?string {
        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($categoryKey);
        $isRootCategory = $this->categoryTreeResolver->isRootCategory($lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey);

        if ($parentCategoryKey !== '') {
            return $isRootCategory
                ? sprintf('The value \'%s\' in field \'%s\' is not valid because a root category cannot be moved under a parent category. Expected: an empty cell for the root category. Please update the value.', $parentCategoryKey, $fieldName)
                : null;
        }

        if (isset($categoriesIndexedByKey[$lowerCaseKey]) || isset($validRowsIndexedByKey[$lowerCaseKey])) {
            return $isRootCategory || !$hasParentColumn ? null : sprintf(CategoryValidationResultBuilderInterface::ERROR_MESSAGE_REQUIRED, $fieldName);
        }

        $existingRootKey = $rootCategoryKey ?? $this->findRootKeyOfEarlierRow($validRowsIndexedByKey);

        if ($existingRootKey === null) {
            return null;
        }

        return sprintf('The value \'\' in field \'%s\' is not valid because the shop allows one root category and already has \'%s\'. Expected: the code of a category in the shop or above in the file. Please update the value.', $fieldName, $existingRootKey);
    }

    /**
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    protected function findRootKeyOfEarlierRow(array $validRowsIndexedByKey): ?string
    {
        foreach ($validRowsIndexedByKey as $validRow) {
            if ($validRow[CategoryDataSetInterface::VALID_ROW_KEY_IS_ROOT] ?? false) {
                return $validRow[CategoryDataSetInterface::VALID_ROW_KEY_CATEGORY_KEY];
            }
        }

        return null;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     */
    protected function findSingleParentError(
        string $parentCategoryKey,
        string $fieldName,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
    ): ?string {
        $lowerCaseParentKey = $this->categoryRowReader->lowerCaseCategoryKey($parentCategoryKey);
        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($categoryKey);

        if ($lowerCaseParentKey === $lowerCaseKey) {
            return sprintf('The value \'%s\' in field \'%s\' is not valid because a category cannot be its own parent. Expected: the key of a different category. Please update the value.', $parentCategoryKey, $fieldName);
        }

        if (!isset($validRowsIndexedByKey[$lowerCaseParentKey]) && $this->categoryTreeResolver->findMainNode($categoriesIndexedByKey[$lowerCaseParentKey] ?? null) === null) {
            return sprintf('The value \'%s\' in field \'%s\' is not valid because the category does not exist in the shop or above in the file. Expected: an existing category code. Please update the value.', $parentCategoryKey, $fieldName);
        }

        if ($this->isInSubtree($lowerCaseParentKey, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode)) {
            return sprintf('The value \'%s\' in field \'%s\' is not valid because the parent is a descendant of the category, which would create a cycle. Expected: a category outside the subtree of \'%s\'. Please update the value.', $parentCategoryKey, $fieldName, $categoryKey);
        }

        return null;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     */
    protected function isInSubtree(
        string $lowerCaseCandidateKey,
        string $lowerCaseKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
    ): bool {
        $visitedKeys = [];
        $currentKey = $lowerCaseCandidateKey;

        while ($currentKey !== '' && !isset($visitedKeys[$currentKey])) {
            if ($currentKey === $lowerCaseKey) {
                return true;
            }

            $visitedKeys[$currentKey] = true;
            $parentKeySetInBatch = $this->findParentSetInBatch($currentKey, $validRowsIndexedByKey);
            $currentKey = $parentKeySetInBatch !== ''
                ? $parentKeySetInBatch
                : $this->findNextKeyAboveInShop($currentKey, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $ascendantKeysIndexedByIdCategoryNode);
        }

        return false;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<string>> $ascendantKeysIndexedByIdCategoryNode
     */
    protected function findNextKeyAboveInShop(
        string $currentKey,
        string $lowerCaseKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $ascendantKeysIndexedByIdCategoryNode,
    ): string {
        $mainNodeTransfer = $this->categoryTreeResolver->findMainNode($categoriesIndexedByKey[$currentKey] ?? null);

        if ($mainNodeTransfer === null) {
            return '';
        }
        $ascendantKeys = array_reverse($ascendantKeysIndexedByIdCategoryNode[$mainNodeTransfer->getIdCategoryNodeOrFail()] ?? []);

        foreach (array_slice($ascendantKeys, 1) as $ascendantKey) {
            if ($ascendantKey === $lowerCaseKey || $this->findParentSetInBatch($ascendantKey, $validRowsIndexedByKey) !== '') {
                return $ascendantKey;
            }
        }

        return '';
    }

    /**
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    protected function findParentSetInBatch(string $lowerCaseKey, array $validRowsIndexedByKey): string
    {
        return (string)($validRowsIndexedByKey[$lowerCaseKey][CategoryDataSetInterface::VALID_ROW_KEY_PARENT] ?? '');
    }
}
