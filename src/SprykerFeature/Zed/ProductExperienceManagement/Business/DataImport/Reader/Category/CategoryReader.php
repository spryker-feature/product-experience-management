<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

use Generated\Shared\Transfer\CategoryLocalizedAttributesTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryAttributeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryStoreTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTemplateTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryAttributeQuery;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Orm\Zed\Category\Persistence\SpyCategoryStoreQuery;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Orm\Zed\Locale\Persistence\SpyLocaleQuery;
use Orm\Zed\Store\Persistence\Map\SpyStoreTableMap;
use Orm\Zed\Store\Persistence\SpyStoreQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\ActiveQuery\ModelCriteria;

class CategoryReader implements CategoryReaderInterface
{
    protected const string COLUMN_PARENT_FK_CATEGORY = 'parent_fk_category';

    protected const string ALIAS_PARENT_NODE = 'parentNode';

    protected const string ALIAS_PARENT_CATEGORY = 'parentCategory';

    protected const string COLUMN_PARENT_CATEGORY_KEY = 'parent_category_key';

    /**
     * @param array<string> $categoryKeys
     *
     * @return array<string, \Generated\Shared\Transfer\CategoryTransfer>
     */
    public function getCategoriesIndexedByCategoryKey(array $categoryKeys): array
    {
        if ($categoryKeys === []) {
            return [];
        }

        return $this->readCategoriesIndexedByCategoryKey($categoryKeys);
    }

    /**
     * @param array<int> $categoryIds
     *
     * @return array<int, \Generated\Shared\Transfer\CategoryTransfer>
     */
    public function getCategoriesIndexedByIdCategory(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $categoriesIndexedById = $this->readCategoriesIndexedByIdCategory($this->createMainNodeQuery()->filterByFkCategory_In($categoryIds));
        $this->addRelations($categoriesIndexedById);

        return $categoriesIndexedById;
    }

    /**
     * @param array<string> $categoryKeys
     *
     * @return array<string, \Generated\Shared\Transfer\CategoryTransfer>
     */
    protected function readCategoriesIndexedByCategoryKey(array $categoryKeys): array
    {
        return $this->indexByLowerCaseKey($this->readCategoriesIndexedByIdCategory($this->createMainNodeQuery()->where('LOWER(Category.CategoryKey) IN ?', $this->lowerCaseCategoryKeys($categoryKeys))));
    }

    /**
     * @param array<string> $categoryKeys
     *
     * @return array<string>
     */
    protected function lowerCaseCategoryKeys(array $categoryKeys): array
    {
        return array_values(array_unique(array_map(mb_strtolower(...), $categoryKeys)));
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedById
     *
     * @return array<string, \Generated\Shared\Transfer\CategoryTransfer>
     */
    protected function indexByLowerCaseKey(array $categoriesIndexedById): array
    {
        $categoriesIndexedByKey = [];

        foreach ($categoriesIndexedById as $categoryTransfer) {
            $categoriesIndexedByKey[mb_strtolower($categoryTransfer->getCategoryKeyOrFail())] = $categoryTransfer;
        }

        return $categoriesIndexedByKey;
    }

    protected function createMainNodeQuery(): SpyCategoryNodeQuery
    {
        return SpyCategoryNodeQuery::create()
            ->filterByIsMain(true)
            ->joinCategory()
            ->joinParentCategoryNode(static::ALIAS_PARENT_NODE)
            ->addAlias(static::ALIAS_PARENT_CATEGORY, SpyCategoryTableMap::TABLE_NAME)
            ->addJoin(sprintf('%s.fk_category', static::ALIAS_PARENT_NODE), sprintf('%s.id_category', static::ALIAS_PARENT_CATEGORY), Criteria::LEFT_JOIN)
            ->withColumn(sprintf('%s.FkCategory', static::ALIAS_PARENT_NODE), static::COLUMN_PARENT_FK_CATEGORY)
            ->withColumn(sprintf('%s.category_key', static::ALIAS_PARENT_CATEGORY), static::COLUMN_PARENT_CATEGORY_KEY)
            ->select([
                SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE,
                SpyCategoryNodeTableMap::COL_FK_CATEGORY,
                SpyCategoryNodeTableMap::COL_IS_ROOT,
                SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE,
                SpyCategoryNodeTableMap::COL_NODE_ORDER,
                SpyCategoryTableMap::COL_CATEGORY_KEY,
                SpyCategoryTableMap::COL_IS_ACTIVE,
                SpyCategoryTableMap::COL_IS_IN_MENU,
                SpyCategoryTableMap::COL_IS_CLICKABLE,
                SpyCategoryTableMap::COL_IS_SEARCHABLE,
                SpyCategoryTableMap::COL_FK_CATEGORY_TEMPLATE,
            ]);
    }

    /**
     * @return array<int, \Generated\Shared\Transfer\CategoryTransfer>
     */
    protected function readCategoriesIndexedByIdCategory(SpyCategoryNodeQuery $mainNodeQuery): array
    {
        $categoriesIndexedById = [];
        $mainNodeRows = $mainNodeQuery
            ->find();

        foreach ($mainNodeRows as $mainNodeRow) {
            $categoryTransfer = $this->mapMainNodeRowToCategoryTransfer($mainNodeRow, new CategoryTransfer());
            $categoriesIndexedById[$categoryTransfer->getIdCategoryOrFail()] = $categoryTransfer;
        }

        if ($categoriesIndexedById !== []) {
            $this->addStoreIds($categoriesIndexedById);
        }

        return $categoriesIndexedById;
    }

    /**
     * @param array<string, mixed> $mainNodeRow
     */
    protected function mapMainNodeRowToCategoryTransfer(array $mainNodeRow, CategoryTransfer $categoryTransfer): CategoryTransfer
    {
        $idParentCategoryNode = $mainNodeRow[SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE];
        $parentNodeTransfer = $idParentCategoryNode === null
            ? null
            : (new NodeTransfer())
                ->setIdCategoryNode((int)$idParentCategoryNode)
                ->setFkCategory((int)$mainNodeRow[static::COLUMN_PARENT_FK_CATEGORY])
                ->setCategory(
                    (new CategoryTransfer())
                        ->setIdCategory((int)$mainNodeRow[static::COLUMN_PARENT_FK_CATEGORY])
                        ->setCategoryKey((string)$mainNodeRow[static::COLUMN_PARENT_CATEGORY_KEY])
                        ->setStoreRelation(new StoreRelationTransfer()),
                );

        return $categoryTransfer
            ->setIdCategory((int)$mainNodeRow[SpyCategoryNodeTableMap::COL_FK_CATEGORY])
            ->setCategoryKey($mainNodeRow[SpyCategoryTableMap::COL_CATEGORY_KEY])
            ->setIsActive((bool)$mainNodeRow[SpyCategoryTableMap::COL_IS_ACTIVE])
            ->setIsInMenu((bool)$mainNodeRow[SpyCategoryTableMap::COL_IS_IN_MENU])
            ->setIsClickable((bool)$mainNodeRow[SpyCategoryTableMap::COL_IS_CLICKABLE])
            ->setIsSearchable((bool)$mainNodeRow[SpyCategoryTableMap::COL_IS_SEARCHABLE])
            ->setFkCategoryTemplate((int)$mainNodeRow[SpyCategoryTableMap::COL_FK_CATEGORY_TEMPLATE])
            ->setCategoryNode(
                (new NodeTransfer())
                    ->setIdCategoryNode((int)$mainNodeRow[SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE])
                    ->setFkCategory((int)$mainNodeRow[SpyCategoryNodeTableMap::COL_FK_CATEGORY])
                    ->setIsRoot((bool)$mainNodeRow[SpyCategoryNodeTableMap::COL_IS_ROOT])
                    ->setIsMain(true)
                    ->setNodeOrder((int)$mainNodeRow[SpyCategoryNodeTableMap::COL_NODE_ORDER])
                    ->setFkParentCategoryNode($parentNodeTransfer?->getIdCategoryNode()),
            )
            ->setParentCategoryNode($parentNodeTransfer)
            ->setStoreRelation(new StoreRelationTransfer());
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedById
     */
    protected function addStoreIds(array $categoriesIndexedById): void
    {
        $categoryTransfersIndexedById = [];

        foreach ($categoriesIndexedById as $categoryTransfer) {
            foreach (array_filter([$categoryTransfer, $categoryTransfer->getParentCategoryNode()?->getCategory()]) as $storeOwnerTransfer) {
                $categoryTransfersIndexedById[$storeOwnerTransfer->getIdCategoryOrFail()][] = $storeOwnerTransfer;
            }
        }

        $storeRows = SpyCategoryStoreQuery::create()
            ->filterByFkCategory_In(array_keys($categoryTransfersIndexedById))
            ->select([SpyCategoryStoreTableMap::COL_FK_CATEGORY, SpyCategoryStoreTableMap::COL_FK_STORE])
            ->find();

        foreach ($storeRows as $storeRow) {
            foreach ($categoryTransfersIndexedById[(int)$storeRow[SpyCategoryStoreTableMap::COL_FK_CATEGORY]] as $categoryTransfer) {
                $categoryTransfer->getStoreRelationOrFail()->addIdStores((int)$storeRow[SpyCategoryStoreTableMap::COL_FK_STORE]);
            }
        }
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedById
     */
    protected function addRelations(array $categoriesIndexedById): void
    {
        if ($categoriesIndexedById === []) {
            return;
        }

        $this->addExtraParents($categoriesIndexedById);
        $this->addLocalizedAttributes($categoriesIndexedById);
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedById
     */
    protected function addExtraParents(array $categoriesIndexedById): void
    {
        $extraNodeRows = SpyCategoryNodeQuery::create()
            ->filterByIsMain(false)
            ->filterByFkCategory_In(array_keys($categoriesIndexedById))
            ->filterByFkParentCategoryNode(null, Criteria::ISNOTNULL)
            ->joinParentCategoryNode(static::ALIAS_PARENT_NODE)
            ->withColumn(sprintf('%s.FkCategory', static::ALIAS_PARENT_NODE), static::COLUMN_PARENT_FK_CATEGORY)
            ->orderByIdCategoryNode()
            ->select([SpyCategoryNodeTableMap::COL_FK_CATEGORY, SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE, static::COLUMN_PARENT_FK_CATEGORY])
            ->find();

        foreach ($extraNodeRows as $extraNodeRow) {
            $categoriesIndexedById[(int)$extraNodeRow[SpyCategoryNodeTableMap::COL_FK_CATEGORY]]->addExtraParent(
                (new NodeTransfer())
                    ->setIdCategoryNode((int)$extraNodeRow[SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE])
                    ->setFkCategory((int)$extraNodeRow[static::COLUMN_PARENT_FK_CATEGORY]),
            );
        }
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedById
     */
    protected function addLocalizedAttributes(array $categoriesIndexedById): void
    {
        $attributeRows = SpyCategoryAttributeQuery::create()
            ->filterByFkCategory_In(array_keys($categoriesIndexedById))
            ->joinLocale()
            ->select([
                SpyCategoryAttributeTableMap::COL_FK_CATEGORY,
                SpyCategoryAttributeTableMap::COL_FK_LOCALE,
                SpyLocaleTableMap::COL_LOCALE_NAME,
                SpyCategoryAttributeTableMap::COL_NAME,
                SpyCategoryAttributeTableMap::COL_META_TITLE,
                SpyCategoryAttributeTableMap::COL_META_DESCRIPTION,
                SpyCategoryAttributeTableMap::COL_META_KEYWORDS,
            ])
            ->find();

        foreach ($attributeRows as $attributeRow) {
            $categoriesIndexedById[(int)$attributeRow[SpyCategoryAttributeTableMap::COL_FK_CATEGORY]]->addLocalizedAttributes(
                (new CategoryLocalizedAttributesTransfer())
                    ->setLocale((new LocaleTransfer())->setIdLocale((int)$attributeRow[SpyCategoryAttributeTableMap::COL_FK_LOCALE])->setLocaleName((string)$attributeRow[SpyLocaleTableMap::COL_LOCALE_NAME]))
                    ->setName((string)$attributeRow[SpyCategoryAttributeTableMap::COL_NAME])
                    ->setMetaTitle($attributeRow[SpyCategoryAttributeTableMap::COL_META_TITLE])
                    ->setMetaDescription($attributeRow[SpyCategoryAttributeTableMap::COL_META_DESCRIPTION])
                    ->setMetaKeywords($attributeRow[SpyCategoryAttributeTableMap::COL_META_KEYWORDS]),
            );
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getStoreIdsIndexedByName(): array
    {
        return $this->readIdsIndexedByName(
            SpyStoreQuery::create()->select([SpyStoreTableMap::COL_ID_STORE, SpyStoreTableMap::COL_NAME]),
            SpyStoreTableMap::COL_NAME,
            SpyStoreTableMap::COL_ID_STORE,
        );
    }

    /**
     * {@inheritDoc}
     */
    public function getLocaleIdsIndexedByLocaleCode(): array
    {
        $localeIdsIndexedByLocaleCode = [];
        $localeRows = SpyLocaleQuery::create()
            ->useLocaleStoreQuery()
                ->filterByFkStore(null, Criteria::ISNOTNULL)
            ->endUse()
            ->distinct()
            ->select([SpyLocaleTableMap::COL_ID_LOCALE, SpyLocaleTableMap::COL_LOCALE_NAME])
            ->find();

        foreach ($localeRows as $localeRow) {
            $localeIdsIndexedByLocaleCode[strtolower((string)$localeRow[SpyLocaleTableMap::COL_LOCALE_NAME])] = (int)$localeRow[SpyLocaleTableMap::COL_ID_LOCALE];
        }

        return $localeIdsIndexedByLocaleCode;
    }

    /**
     * {@inheritDoc}
     */
    public function getCategoryTemplateIdsIndexedByName(): array
    {
        return $this->readIdsIndexedByName(
            SpyCategoryTemplateQuery::create()->select([SpyCategoryTemplateTableMap::COL_ID_CATEGORY_TEMPLATE, SpyCategoryTemplateTableMap::COL_NAME]),
            SpyCategoryTemplateTableMap::COL_NAME,
            SpyCategoryTemplateTableMap::COL_ID_CATEGORY_TEMPLATE,
        );
    }

    /**
     * @return array<string, int>
     */
    protected function readIdsIndexedByName(ModelCriteria $query, string $nameColumn, string $idColumn): array
    {
        $idsIndexedByName = [];

        foreach ($query->find() as $row) {
            $idsIndexedByName[(string)$row[$nameColumn]] = (int)$row[$idColumn];
        }

        return $idsIndexedByName;
    }
}
