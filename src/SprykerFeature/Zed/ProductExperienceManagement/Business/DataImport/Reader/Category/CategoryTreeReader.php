<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

use Orm\Zed\Category\Persistence\Map\SpyCategoryAttributeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryClosureTableTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryClosureTableQuery;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Orm\Zed\ProductCategory\Persistence\Map\SpyProductCategoryTableMap;
use Orm\Zed\ProductCategory\Persistence\SpyProductCategoryQuery;

class CategoryTreeReader implements CategoryTreeReaderInterface
{
    protected const string ALIAS_ID_CATEGORY_NODE_DESCENDANT = 'id_category_node_descendant';

    /**
     * @param array<int> $categoryNodeIds
     *
     * @return array<int, array<string>>
     */
    public function getAscendantCategoryKeysGroupedByIdCategoryNode(array $categoryNodeIds): array
    {
        if ($categoryNodeIds === []) {
            return [];
        }

        $ascendantCategoryKeysIndexedByIdCategoryNode = [];
        $ascendantRows = SpyCategoryNodeQuery::create()
            ->useClosureTableQuery()
                ->filterByFkCategoryNodeDescendant_In($categoryNodeIds)
                ->withColumn(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT, static::ALIAS_ID_CATEGORY_NODE_DESCENDANT)
            ->endUse()
            ->joinCategory()
            ->select([static::ALIAS_ID_CATEGORY_NODE_DESCENDANT, SpyCategoryTableMap::COL_CATEGORY_KEY])
            ->find();

        foreach ($ascendantRows as $ascendantRow) {
            $ascendantCategoryKeysIndexedByIdCategoryNode[(int)$ascendantRow[static::ALIAS_ID_CATEGORY_NODE_DESCENDANT]][] = mb_strtolower((string)$ascendantRow[SpyCategoryTableMap::COL_CATEGORY_KEY]);
        }

        return $ascendantCategoryKeysIndexedByIdCategoryNode;
    }

    /**
     * @param array<int> $parentCategoryNodeIds
     *
     * @return array<int, array<int, array<string>>>
     */
    public function getSiblingNamesGroupedByIdParentCategoryNode(array $parentCategoryNodeIds): array
    {
        if ($parentCategoryNodeIds === []) {
            return [];
        }

        $siblingNamesIndexedByParentCategoryNodeId = [];
        $siblingNameRows = SpyCategoryNodeQuery::create()
            ->filterByFkParentCategoryNode_In($parentCategoryNodeIds)
            ->useCategoryQuery()
                ->useAttributeQuery()
                ->endUse()
            ->endUse()
            ->select([SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_FK_CATEGORY, SpyCategoryAttributeTableMap::COL_NAME])
            ->find();

        foreach ($siblingNameRows as $siblingNameRow) {
            $siblingNamesIndexedByParentCategoryNodeId[(int)$siblingNameRow[SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE]][(int)$siblingNameRow[SpyCategoryNodeTableMap::COL_FK_CATEGORY]][] = mb_strtolower((string)$siblingNameRow[SpyCategoryAttributeTableMap::COL_NAME]);
        }

        return $siblingNamesIndexedByParentCategoryNodeId;
    }

    public function findRootCategoryKey(): ?string
    {
        $rootCategoryKey = SpyCategoryNodeQuery::create()
            ->filterByIsRoot(true)
            ->joinCategory()
            ->select([SpyCategoryTableMap::COL_CATEGORY_KEY])
            ->findOne();

        return $rootCategoryKey === null ? null : (string)$rootCategoryKey;
    }

    /**
     * @return array<int, int>
     */
    public function getSubtreeDepthsIndexedByIdCategoryNode(int $idCategoryNode): array
    {
        return $this->getClosureDepthsIndexedByIdCategoryNode(SpyCategoryClosureTableQuery::create()->filterByFkCategoryNode($idCategoryNode), SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT);
    }

    /**
     * @return array<int, int>
     */
    public function getAncestorDepthsIndexedByIdCategoryNode(int $idCategoryNode): array
    {
        return $this->getClosureDepthsIndexedByIdCategoryNode(SpyCategoryClosureTableQuery::create()->filterByFkCategoryNodeDescendant($idCategoryNode), SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE);
    }

    /**
     * @return array<int, int>
     */
    protected function getClosureDepthsIndexedByIdCategoryNode(SpyCategoryClosureTableQuery $closureTableQuery, string $nodeColumn): array
    {
        $closureRows = $closureTableQuery
            ->orderByDepth()
            ->select([$nodeColumn, SpyCategoryClosureTableTableMap::COL_DEPTH])
            ->find();
        $depths = [];

        foreach ($closureRows as $closureRow) {
            $depths[(int)$closureRow[$nodeColumn]] = (int)$closureRow[SpyCategoryClosureTableTableMap::COL_DEPTH];
        }

        return $depths;
    }

    /**
     * @return array<int>
     */
    public function getExtraCategoryNodeIds(int $idCategory): array
    {
        $extraNodeIds = [];
        $extraNodeRows = SpyCategoryNodeQuery::create()
            ->filterByFkCategory($idCategory)
            ->filterByIsMain(false)
            ->select([SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_FK_CATEGORY])
            ->find();

        foreach ($extraNodeRows as $extraNodeRow) {
            $extraNodeIds[] = (int)$extraNodeRow[SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE];
        }

        return $extraNodeIds;
    }

    /**
     * @return array<int>
     */
    public function getCategoryIdsOfCategoryNodeAndChildren(int $idCategoryNode): array
    {
        $categoryIds = [];
        $nodeRows = SpyCategoryNodeQuery::create()
            ->filterByIdCategoryNode($idCategoryNode)
            ->_or()
            ->filterByFkParentCategoryNode($idCategoryNode)
            ->select([SpyCategoryNodeTableMap::COL_FK_CATEGORY, SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE])
            ->find();

        foreach ($nodeRows as $nodeRow) {
            $categoryIds[] = (int)$nodeRow[SpyCategoryNodeTableMap::COL_FK_CATEGORY];
        }

        return $categoryIds;
    }

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int>
     */
    public function getAscendantCategoryNodeIds(array $nodeIds): array
    {
        $closureRows = SpyCategoryClosureTableQuery::create()
            ->filterByFkCategoryNodeDescendant_In($nodeIds)
            ->select([SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE, SpyCategoryClosureTableTableMap::COL_DEPTH])
            ->find();
        $ascendantNodeIds = [];

        foreach ($closureRows as $closureRow) {
            $ascendantNodeIds[] = (int)$closureRow[SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE];
        }

        return $ascendantNodeIds;
    }

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int>
     */
    public function getProductAbstractIdsByCategoryNodeIds(array $nodeIds): array
    {
        $productAbstractIds = [];
        $productCategoryRows = SpyProductCategoryQuery::create()
            ->useSpyCategoryQuery()
                ->useNodeQuery()
                    ->filterByIdCategoryNode_In($nodeIds)
                ->endUse()
            ->endUse()
            ->select([SpyProductCategoryTableMap::COL_FK_PRODUCT_ABSTRACT, SpyProductCategoryTableMap::COL_FK_CATEGORY])
            ->find();

        foreach ($productCategoryRows as $productCategoryRow) {
            $productAbstractIds[] = (int)$productCategoryRow[SpyProductCategoryTableMap::COL_FK_PRODUCT_ABSTRACT];
        }

        return $productAbstractIds;
    }
}
