<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;

class CategoryCoreExportStep implements ExportStepInterface
{
    protected const string INTERNAL_COLUMN_ID_CATEGORY = '_id_category';

    protected const string COLUMN_CATEGORY_CODE = 'Category Code';

    protected const string COLUMN_PARENT_CATEGORY_CODE = 'Parent Category Code';

    protected const string COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES = 'Additional Parent Category Codes';

    protected const string COLUMN_STORES = 'Stores';

    protected const string COLUMN_TEMPLATE = 'Template';

    protected const string COLUMN_IS_ACTIVE = 'Active';

    protected const string COLUMN_IS_IN_MENU = 'In Menu';

    protected const string COLUMN_IS_CLICKABLE = 'Clickable';

    protected const string COLUMN_IS_SEARCHABLE = 'Searchable';

    protected const string COLUMN_SORT_ORDER = 'Sort Order';

    protected const string LIST_SEPARATOR = ';';

    protected const string FLAG_TRUE = 'yes';

    protected const string FLAG_FALSE = 'no';

    protected const string LOCALE_SEPARATOR = '_';

    protected const string LOCALE_CODE_SEPARATOR = '-';

    protected const string COLUMN_FORMAT_NAME = 'Name (%s)';

    protected const string COLUMN_FORMAT_META_TITLE = 'Meta Title (%s)';

    protected const string COLUMN_FORMAT_META_DESCRIPTION = 'Meta Description (%s)';

    protected const string COLUMN_FORMAT_META_KEYWORDS = 'Meta Keywords (%s)';

    public function __construct(
        protected CategoryReaderInterface $categoryReader,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();

        $categoriesIndexedById = $this->categoryReader->getCategoriesIndexedByIdCategory($this->extractCategoryIds($rows));
        $categoryKeysIndexedById = $this->getCategoryKeysIndexedByIdCategory($categoriesIndexedById);
        $storeNamesIndexedById = array_flip($this->categoryReader->getStoreIdsIndexedByName());
        $templateNamesIndexedById = array_flip($this->categoryReader->getCategoryTemplateIdsIndexedByName());

        foreach ($rows as $index => $row) {
            $categoryTransfer = $categoriesIndexedById[(int)($row[static::INTERNAL_COLUMN_ID_CATEGORY] ?? 0)] ?? null;

            if ($categoryTransfer === null) {
                continue;
            }

            $values = [
                static::COLUMN_CATEGORY_CODE => $categoryTransfer->getCategoryKeyOrFail(),
                static::COLUMN_PARENT_CATEGORY_CODE => $categoryKeysIndexedById[$categoryTransfer->getParentCategoryNode()?->getFkCategory()] ?? '',
                static::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES => $this->formatAdditionalParents($categoryTransfer, $categoryKeysIndexedById),
                static::COLUMN_STORES => $this->formatStores($categoryTransfer, $storeNamesIndexedById),
                static::COLUMN_TEMPLATE => $templateNamesIndexedById[$categoryTransfer->getFkCategoryTemplate()] ?? '',
                static::COLUMN_IS_ACTIVE => $this->formatFlag($categoryTransfer->getIsActive()),
                static::COLUMN_IS_IN_MENU => $this->formatFlag($categoryTransfer->getIsInMenu()),
                static::COLUMN_IS_CLICKABLE => $this->formatFlag($categoryTransfer->getIsClickable()),
                static::COLUMN_IS_SEARCHABLE => $this->formatFlag($categoryTransfer->getIsSearchable()),
                static::COLUMN_SORT_ORDER => (string)($categoryTransfer->getCategoryNode()?->getNodeOrder() ?? 0),
            ] + $this->formatLocalizedAttributesIndexedByColumn($categoryTransfer);

            foreach ($values as $column => $value) {
                if (in_array($column, $columns, true)) {
                    $rows[$index][$column] = $value;
                }
            }
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<int>
     */
    protected function extractCategoryIds(array $rows): array
    {
        $categoryIds = [];

        foreach ($rows as $row) {
            if (isset($row[static::INTERNAL_COLUMN_ID_CATEGORY])) {
                $categoryIds[] = (int)$row[static::INTERNAL_COLUMN_ID_CATEGORY];
            }
        }

        return array_values(array_unique($categoryIds));
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedById
     *
     * @return array<int, string>
     */
    protected function getCategoryKeysIndexedByIdCategory(array $categoriesIndexedById): array
    {
        $parentCategoryIds = [];

        foreach ($categoriesIndexedById as $categoryTransfer) {
            foreach ($this->collectParentNodes($categoryTransfer) as $parentNodeTransfer) {
                $idParentCategory = $parentNodeTransfer->getFkCategory();

                if ($idParentCategory !== null && !isset($categoriesIndexedById[$idParentCategory])) {
                    $parentCategoryIds[$idParentCategory] = $idParentCategory;
                }
            }
        }

        $categoryKeysIndexedById = [];

        foreach ($categoriesIndexedById + $this->categoryReader->getCategoriesIndexedByIdCategory(array_values($parentCategoryIds)) as $idCategory => $categoryTransfer) {
            $categoryKeysIndexedById[$idCategory] = $categoryTransfer->getCategoryKeyOrFail();
        }

        return $categoryKeysIndexedById;
    }

    /**
     * @return array<\Generated\Shared\Transfer\NodeTransfer>
     */
    protected function collectParentNodes(CategoryTransfer $categoryTransfer): array
    {
        $parentNodeTransfers = $categoryTransfer->getExtraParents()->getArrayCopy();

        if ($categoryTransfer->getParentCategoryNode() !== null) {
            $parentNodeTransfers[] = $categoryTransfer->getParentCategoryNode();
        }

        return $parentNodeTransfers;
    }

    /**
     * @param array<int, string> $categoryKeysIndexedById
     */
    protected function formatAdditionalParents(CategoryTransfer $categoryTransfer, array $categoryKeysIndexedById): string
    {
        $items = [];

        foreach ($categoryTransfer->getExtraParents() as $extraParentNodeTransfer) {
            $parentCategoryKey = $categoryKeysIndexedById[$extraParentNodeTransfer->getFkCategory()] ?? null;

            if ($parentCategoryKey !== null) {
                $items[] = $parentCategoryKey;
            }
        }

        return implode(static::LIST_SEPARATOR, $items);
    }

    /**
     * @param array<int, string> $storeNamesIndexedById
     */
    protected function formatStores(CategoryTransfer $categoryTransfer, array $storeNamesIndexedById): string
    {
        $storeNames = [];

        foreach ($categoryTransfer->getStoreRelation()?->getIdStores() ?? [] as $idStore) {
            if (isset($storeNamesIndexedById[$idStore])) {
                $storeNames[] = $storeNamesIndexedById[$idStore];
            }
        }

        sort($storeNames);

        return implode(static::LIST_SEPARATOR, $storeNames);
    }

    protected function formatFlag(?bool $flag): string
    {
        return $flag ? static::FLAG_TRUE : static::FLAG_FALSE;
    }

    /**
     * @return array<string, string>
     */
    protected function formatLocalizedAttributesIndexedByColumn(CategoryTransfer $categoryTransfer): array
    {
        $values = [];

        foreach ($categoryTransfer->getLocalizedAttributes() as $categoryLocalizedAttributesTransfer) {
            $locale = strtoupper(str_replace(static::LOCALE_SEPARATOR, static::LOCALE_CODE_SEPARATOR, $categoryLocalizedAttributesTransfer->getLocaleOrFail()->getLocaleNameOrFail()));
            $values[sprintf(static::COLUMN_FORMAT_NAME, $locale)] = (string)$categoryLocalizedAttributesTransfer->getName();
            $values[sprintf(static::COLUMN_FORMAT_META_TITLE, $locale)] = (string)$categoryLocalizedAttributesTransfer->getMetaTitle();
            $values[sprintf(static::COLUMN_FORMAT_META_DESCRIPTION, $locale)] = (string)$categoryLocalizedAttributesTransfer->getMetaDescription();
            $values[sprintf(static::COLUMN_FORMAT_META_KEYWORDS, $locale)] = (string)$categoryLocalizedAttributesTransfer->getMetaKeywords();
        }

        return $values;
    }
}
