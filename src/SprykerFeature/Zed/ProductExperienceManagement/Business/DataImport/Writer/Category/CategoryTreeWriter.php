<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Orm\Zed\Category\Persistence\SpyCategoryClosureTable;
use Orm\Zed\Category\Persistence\SpyCategoryClosureTableQuery;
use Orm\Zed\Category\Persistence\SpyCategoryNode;
use Orm\Zed\Url\Persistence\Map\SpyUrlTableMap;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;

class CategoryTreeWriter implements CategoryTreeWriterInterface
{
    protected const int DEPTH_SELF = 0;

    public function __construct(
        protected CategoryTreeReaderInterface $categoryTreeReader,
    ) {
    }

    public function createNode(int $idCategory, ?int $idParentCategoryNode, bool $isMain, int $nodeOrder): SpyCategoryNode
    {
        $nodeEntity = (new SpyCategoryNode())
            ->setFkCategory($idCategory)
            ->setFkParentCategoryNode($idParentCategoryNode)
            ->setIsMain($isMain)
            ->setIsRoot($isMain && $idParentCategoryNode === null)
            ->setNodeOrder($nodeOrder);
        $nodeEntity->save();
        $this->createClosureTableRows($nodeEntity->getIdCategoryNode(), $idParentCategoryNode);

        return $nodeEntity;
    }

    protected function createClosureTableRows(int $idCategoryNode, ?int $idParentCategoryNode): void
    {
        $ancestorDepths = $idParentCategoryNode === null ? [] : $this->categoryTreeReader->getAncestorDepthsIndexedByIdCategoryNode($idParentCategoryNode);

        foreach ($ancestorDepths as $idAncestorNode => $depth) {
            $this->createClosureTableRow($idAncestorNode, $idCategoryNode, $depth + 1);
        }

        $this->createClosureTableRow($idCategoryNode, $idCategoryNode, static::DEPTH_SELF);
    }

    protected function createClosureTableRow(int $idCategoryNode, int $idCategoryNodeDescendant, int $depth): void
    {
        (new SpyCategoryClosureTable())
            ->setFkCategoryNode($idCategoryNode)
            ->setFkCategoryNodeDescendant($idCategoryNodeDescendant)
            ->setDepth($depth)
            ->save();
    }

    public function moveSubtree(SpyCategoryNode $nodeEntity, int $idNewParentCategoryNode): void
    {
        $nodeEntity->setFkParentCategoryNode($idNewParentCategoryNode);
        $subtreeDepths = $this->categoryTreeReader->getSubtreeDepthsIndexedByIdCategoryNode($nodeEntity->getIdCategoryNode());
        SpyCategoryClosureTableQuery::create()
            ->filterByFkCategoryNodeDescendant_In(array_keys($subtreeDepths))
            ->filterByFkCategoryNode(array_keys($subtreeDepths), Criteria::NOT_IN)
            ->delete();

        foreach ($this->categoryTreeReader->getAncestorDepthsIndexedByIdCategoryNode($idNewParentCategoryNode) as $idAncestorNode => $ancestorDepth) {
            foreach ($subtreeDepths as $idDescendantNode => $descendantDepth) {
                $this->createClosureTableRow($idAncestorNode, $idDescendantNode, $ancestorDepth + 1 + $descendantDepth);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    public function deleteNode(SpyCategoryNode $nodeEntity): array
    {
        $idCategoryNode = $nodeEntity->getIdCategoryNode();
        $deletedUrlIds = [];
        $urlRows = SpyUrlQuery::create()
            ->filterByFkResourceCategorynode($idCategoryNode)
            ->select([SpyUrlTableMap::COL_ID_URL, SpyUrlTableMap::COL_FK_RESOURCE_CATEGORYNODE])
            ->find();

        foreach ($urlRows as $urlRow) {
            $deletedUrlIds[] = (int)$urlRow[SpyUrlTableMap::COL_ID_URL];
        }

        SpyUrlQuery::create()->filterByFkResourceCategorynode($idCategoryNode)->delete();
        SpyCategoryClosureTableQuery::create()->filterByFkCategoryNode($idCategoryNode)->_or()->filterByFkCategoryNodeDescendant($idCategoryNode)->delete();
        $nodeEntity->delete();

        return $deletedUrlIds;
    }
}
