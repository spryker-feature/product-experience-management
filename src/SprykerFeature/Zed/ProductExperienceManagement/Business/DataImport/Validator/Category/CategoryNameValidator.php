<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;

class CategoryNameValidator implements CategoryNameValidatorInterface
{
    protected const string LOCALE_SEPARATOR = '_';

    protected const string LOCALE_CODE_SEPARATOR = '-';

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
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<int, array<int, array<string>>> $siblingNamesIndexedByParentCategoryNodeId
     * @param array<string, string> $propertyNamesInFile
     */
    public function validateNames(
        array $row,
        int $rowNumber,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $siblingNamesIndexedByParentCategoryNodeId,
        array $propertyNamesInFile,
        bool $hasValidParent,
    ): ImportRowValidationCollectionTransfer {
        return $this->categoryValidationResultBuilder->createImportRowValidationCollection(
            $rowNumber,
            $this->findNameErrors($row, $categoryKey, $categoriesIndexedByKey, $validRowsIndexedByKey, $localeIdsIndexedByLocaleCode, $siblingNamesIndexedByParentCategoryNodeId, $propertyNamesInFile, $hasValidParent),
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<int, array<int, array<string>>> $siblingNamesIndexedByParentCategoryNodeId
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findNameErrors(
        array $row,
        string $categoryKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $siblingNamesIndexedByParentCategoryNodeId,
        array $propertyNamesInFile,
        bool $hasValidParent,
    ): array {
        $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($categoryKey);
        $categoryTransfer = $categoriesIndexedByKey[$lowerCaseKey] ?? null;
        $namesIndexedByLocaleCode = $this->categoryRowReader->getNamesIndexedByLocaleCode($row);
        $filledNamesIndexedByLocaleCode = array_filter($namesIndexedByLocaleCode);
        $errorMessages = [];

        if ($categoryTransfer === null && !isset($validRowsIndexedByKey[$lowerCaseKey])) {
            foreach (array_keys($localeIdsIndexedByLocaleCode) as $localeCode) {
                if (isset($filledNamesIndexedByLocaleCode[$localeCode])) {
                    continue;
                }

                $errorMessages[] = sprintf('The value \'\' in field \'%s\' is not valid because a new category needs a name in every locale. Expected: a name for the locale \'%s\'. Please update the value.', $this->getLocalizedFieldName(CategoryDataSetInterface::COLUMN_PREFIX_NAME, $localeCode, $propertyNamesInFile), $this->formatLocaleCode($localeCode));
            }
        }

        if ($categoryTransfer !== null || isset($validRowsIndexedByKey[$lowerCaseKey])) {
            $errorMessages = [...$errorMessages, ...$this->findEmptiedNameErrors($row, $namesIndexedByLocaleCode, $propertyNamesInFile)];
        }

        if (!$hasValidParent) {
            return $errorMessages;
        }

        $lowerCaseParentKey = $this->categoryTreeResolver->getLowerCaseParentKey($row, $lowerCaseKey, $categoriesIndexedByKey, $validRowsIndexedByKey);

        return [...$errorMessages, ...$this->findNamesUsedOnTheSameLevelErrors($filledNamesIndexedByLocaleCode, $lowerCaseKey, $lowerCaseParentKey, $categoryTransfer, $categoriesIndexedByKey, $validRowsIndexedByKey, $siblingNamesIndexedByParentCategoryNodeId, $propertyNamesInFile)];
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $namesIndexedByLocaleCode
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findEmptiedNameErrors(array $row, array $namesIndexedByLocaleCode, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($namesIndexedByLocaleCode as $localeCode => $name) {
            $column = sprintf('%s.%s', CategoryDataSetInterface::COLUMN_PREFIX_NAME, $localeCode);

            if ($name !== '' || !$this->categoryRowReader->hasColumn($row, $column)) {
                continue;
            }

            $fieldName = $this->getLocalizedFieldName(CategoryDataSetInterface::COLUMN_PREFIX_NAME, $localeCode, $propertyNamesInFile);
            $errorMessages[] = sprintf(CategoryValidationResultBuilderInterface::ERROR_MESSAGE_REQUIRED, $fieldName);
        }

        return $errorMessages;
    }

    /**
     * @param array<string, string> $filledNamesIndexedByLocaleCode
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     * @param array<int, array<int, array<string>>> $siblingNamesIndexedByParentCategoryNodeId
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findNamesUsedOnTheSameLevelErrors(
        array $filledNamesIndexedByLocaleCode,
        string $lowerCaseKey,
        string $lowerCaseParentKey,
        ?CategoryTransfer $categoryTransfer,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey,
        array $siblingNamesIndexedByParentCategoryNodeId,
        array $propertyNamesInFile,
    ): array {
        $idParentCategoryNode = $this->categoryTreeResolver->findIdParentCategoryNode($lowerCaseParentKey, $categoryTransfer, $categoriesIndexedByKey);
        $siblingNamesIndexedByIdCategory = $this->removeSiblingsMovedByEarlierRows(
            $siblingNamesIndexedByParentCategoryNodeId[$idParentCategoryNode ?? 0] ?? [],
            $lowerCaseParentKey,
            $categoriesIndexedByKey,
            $validRowsIndexedByKey,
        );
        unset($siblingNamesIndexedByIdCategory[$categoryTransfer?->getIdCategory() ?? 0]);
        $errorMessages = [];

        foreach ($filledNamesIndexedByLocaleCode as $localeCode => $name) {
            $fieldName = $this->getLocalizedFieldName(CategoryDataSetInterface::COLUMN_PREFIX_NAME, $localeCode, $propertyNamesInFile);

            if ($this->isNameUsedByAnEarlierRow($name, $lowerCaseKey, $lowerCaseParentKey, $idParentCategoryNode, $localeCode, $validRowsIndexedByKey)) {
                $errorMessages[] = sprintf('The value \'%s\' in field \'%s\' is not valid because an earlier row of this batch imports a category with this name on the same level. Expected: a name that is unique on its level. Please update the value.', $name, $fieldName);

                continue;
            }

            if ($this->isNameUsedByASibling($name, $siblingNamesIndexedByIdCategory)) {
                $errorMessages[] = sprintf('The value \'%s\' in field \'%s\' is not valid because another category on the same level already has this name. Expected: a name that is unique on its level. Please update the value.', $name, $fieldName);
            }
        }

        return $errorMessages;
    }

    /**
     * @param array<int, array<string>> $siblingNamesIndexedByIdCategory
     */
    protected function isNameUsedByASibling(string $name, array $siblingNamesIndexedByIdCategory): bool
    {
        $lowerCaseName = mb_strtolower($name);

        foreach ($siblingNamesIndexedByIdCategory as $siblingNames) {
            if (in_array($lowerCaseName, $siblingNames, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     */
    protected function isNameUsedByAnEarlierRow(
        string $name,
        string $lowerCaseKey,
        string $lowerCaseParentKey,
        ?int $idParentCategoryNode,
        string $localeCode,
        array $validRowsIndexedByKey,
    ): bool {
        foreach ($validRowsIndexedByKey as $earlierLowerCaseKey => $validRow) {
            if ($earlierLowerCaseKey === $lowerCaseKey) {
                continue;
            }

            $isSameLevel = $idParentCategoryNode !== null || $validRow[CategoryDataSetInterface::VALID_ROW_KEY_ID_PARENT_NODE] !== null
                ? $validRow[CategoryDataSetInterface::VALID_ROW_KEY_ID_PARENT_NODE] === $idParentCategoryNode
                : $validRow[CategoryDataSetInterface::VALID_ROW_KEY_PARENT] === $lowerCaseParentKey;

            if ($isSameLevel && mb_strtolower($validRow[CategoryDataSetInterface::VALID_ROW_KEY_NAMES][$localeCode] ?? '') === mb_strtolower($name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, array<string>> $siblingNamesIndexedByIdCategory
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, array<string, mixed>> $validRowsIndexedByKey
     *
     * @return array<int, array<string>>
     */
    protected function removeSiblingsMovedByEarlierRows(
        array $siblingNamesIndexedByIdCategory,
        string $lowerCaseParentKey,
        array $categoriesIndexedByKey,
        array $validRowsIndexedByKey
    ): array {
        foreach ($validRowsIndexedByKey as $earlierLowerCaseKey => $validRow) {
            $idCategory = ($categoriesIndexedByKey[$earlierLowerCaseKey] ?? null)?->getIdCategory();

            if ($idCategory !== null && $validRow[CategoryDataSetInterface::VALID_ROW_KEY_PARENT] !== '' && $validRow[CategoryDataSetInterface::VALID_ROW_KEY_PARENT] !== $lowerCaseParentKey) {
                unset($siblingNamesIndexedByIdCategory[$idCategory]);
            }
        }

        return $siblingNamesIndexedByIdCategory;
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function getLocalizedFieldName(string $columnPrefix, string $localeCode, array $propertyNamesInFile): string
    {
        $column = sprintf('%s.%s', $columnPrefix, $localeCode);

        return $propertyNamesInFile[$column] ?? sprintf('%s (%s)', ucwords(str_replace('_', ' ', $columnPrefix)), $this->formatLocaleCode($localeCode));
    }

    protected function formatLocaleCode(string $localeCode): string
    {
        return strtoupper(str_replace(static::LOCALE_SEPARATOR, static::LOCALE_CODE_SEPARATOR, $localeCode));
    }
}
