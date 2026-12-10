<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Category\Persistence\SpyCategoryNode;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Spryker\Zed\Category\Dependency\CategoryEvents;
use Spryker\Zed\Url\Dependency\UrlEvents;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category\CategoryPublishEventExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;

class CategoryExtraParentNodeWriter implements CategoryExtraParentNodeWriterInterface
{
    public function __construct(
        protected CategoryTreeWriterInterface $categoryTreeWriter,
        protected CategoryTreeReaderInterface $categoryTreeReader,
        protected CategoryPublishEventExpanderInterface $categoryPublishEventExpander,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function syncExtraParentNodes(
        int $idCategory,
        array $extraParentNodeIds,
        ImportStepResponseTransfer $importStepResponseTransfer,
        array &$movedNodeIds
    ): array {
        $parentNodeIdsToAdd = array_combine($extraParentNodeIds, $extraParentNodeIds);
        $extraNodeIds = [];
        $deletedNodeIds = [];
        $deletedUrlIds = [];
        $extraNodeEntities = SpyCategoryNodeQuery::create()->filterByFkCategory($idCategory)->filterByIsMain(false)->find();

        foreach ($extraNodeEntities as $extraNodeEntity) {
            if (!isset($parentNodeIdsToAdd[$extraNodeEntity->getFkParentCategoryNode()])) {
                $this->deleteNodeMovingChildren($extraNodeEntity, (int)$extraNodeEntity->getFkParentCategoryNode(), $movedNodeIds, $deletedNodeIds, $deletedUrlIds);

                continue;
            }

            unset($parentNodeIdsToAdd[$extraNodeEntity->getFkParentCategoryNode()]);
            $extraNodeIds[] = $extraNodeEntity->getIdCategoryNode();
        }

        foreach ($parentNodeIdsToAdd as $idParentCategoryNode) {
            $extraNodeIds[] = $this->categoryTreeWriter->createNode($idCategory, $idParentCategoryNode, false, CategoryExtraParentNodeWriterInterface::NODE_ORDER_EXTRA_PARENT)->getIdCategoryNode();
        }

        $this->categoryPublishEventExpander->expandWithPublishEvents($importStepResponseTransfer, [
            CategoryEvents::CATEGORY_NODE_UNPUBLISH => $deletedNodeIds,
            UrlEvents::URL_UNPUBLISH => $deletedUrlIds,
        ]);

        return $extraNodeIds;
    }

    /**
     * @param array<int> $movedNodeIds
     * @param array<int> $deletedNodeIds
     * @param array<int> $deletedUrlIds
     */
    protected function deleteNodeMovingChildren(
        SpyCategoryNode $nodeEntity,
        int $idDestinationNode,
        array &$movedNodeIds,
        array &$deletedNodeIds,
        array &$deletedUrlIds,
    ): void {
        $destinationCategoryIds = $this->categoryTreeReader->getCategoryIdsOfCategoryNodeAndChildren($idDestinationNode);
        $childNodeEntities = SpyCategoryNodeQuery::create()->filterByFkParentCategoryNode($nodeEntity->getIdCategoryNode())->find();

        foreach ($childNodeEntities as $childNodeEntity) {
            if (in_array($childNodeEntity->getFkCategory(), $destinationCategoryIds, true)) {
                $this->deleteNodeMovingChildren($childNodeEntity, $idDestinationNode, $movedNodeIds, $deletedNodeIds, $deletedUrlIds);

                continue;
            }

            $this->categoryTreeWriter->moveSubtree($childNodeEntity, $idDestinationNode);
            $childNodeEntity->save();
            $movedNodeIds[] = (int)$childNodeEntity->getIdCategoryNode();
        }

        $deletedNodeIds[] = (int)$nodeEntity->getIdCategoryNode();
        $deletedUrlIds = [...$deletedUrlIds, ...$this->categoryTreeWriter->deleteNode($nodeEntity)];
    }
}
