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
use Spryker\Zed\ProductCategory\Dependency\ProductCategoryEvents;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category\CategoryPublishEventExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;

class CategoryNodeWriter implements CategoryNodeWriterInterface
{
    public function __construct(
        protected CategoryTreeWriterInterface $categoryTreeWriter,
        protected CategoryExtraParentNodeWriterInterface $categoryExtraParentNodeWriter,
        protected CategoryTreeReaderInterface $categoryTreeReader,
        protected CategoryUrlWriterInterface $categoryUrlWriter,
        protected CategoryPublishEventExpanderInterface $categoryPublishEventExpander,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function createNodes(
        int $idCategory,
        ?int $idParentCategoryNode,
        int $nodeOrder,
        array $extraParentNodeIds,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): SpyCategoryNode {
        $mainNodeEntity = $this->categoryTreeWriter->createNode($idCategory, $idParentCategoryNode, true, $nodeOrder);
        $nodeIds = [$mainNodeEntity->getIdCategoryNode()];

        foreach ($extraParentNodeIds as $idExtraParentCategoryNode) {
            $nodeIds[] = $this->categoryTreeWriter->createNode($idCategory, $idExtraParentCategoryNode, false, CategoryExtraParentNodeWriterInterface::NODE_ORDER_EXTRA_PARENT)->getIdCategoryNode();
        }

        $this->categoryUrlWriter->syncUrlsOfSubtrees($nodeIds, $importStepResponseTransfer);
        $this->categoryPublishEventExpander->expandWithPublishEvents($importStepResponseTransfer, [CategoryEvents::CATEGORY_NODE_PUBLISH => $this->categoryTreeReader->getAscendantCategoryNodeIds($nodeIds)]);

        return $mainNodeEntity;
    }

    /**
     * {@inheritDoc}
     */
    public function updateNodes(
        int $idCategoryNode,
        ?int $idParentCategoryNode,
        ?int $nodeOrder,
        ?array $extraParentNodeIds,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): void {
        $mainNodeEntity = SpyCategoryNodeQuery::create()->findOneByIdCategoryNode($idCategoryNode);

        if ($mainNodeEntity === null) {
            return;
        }

        if ($idParentCategoryNode !== null && $idParentCategoryNode !== $mainNodeEntity->getFkParentCategoryNode()) {
            $this->categoryTreeWriter->moveSubtree($mainNodeEntity, $idParentCategoryNode);
        }

        if ($nodeOrder !== null) {
            $mainNodeEntity->setNodeOrder($nodeOrder);
        }

        if ($mainNodeEntity->isModified()) {
            $mainNodeEntity->save();
        }

        $movedNodeIds = [];
        $extraNodeIds = $extraParentNodeIds === null
            ? $this->categoryTreeReader->getExtraCategoryNodeIds($mainNodeEntity->getFkCategory())
            : $this->categoryExtraParentNodeWriter->syncExtraParentNodes($mainNodeEntity->getFkCategory(), $extraParentNodeIds, $importStepResponseTransfer, $movedNodeIds);
        $nodeIds = [$mainNodeEntity->getIdCategoryNode(), ...$extraNodeIds, ...$movedNodeIds];
        $this->categoryUrlWriter->syncUrlsOfSubtrees($nodeIds, $importStepResponseTransfer);
        $subtreeNodeIds = array_keys($this->categoryTreeReader->getSubtreeDepthsIndexedByIdCategoryNode($mainNodeEntity->getIdCategoryNode()));

        foreach ($movedNodeIds as $idMovedNode) {
            $subtreeNodeIds = [...$subtreeNodeIds, ...array_keys($this->categoryTreeReader->getSubtreeDepthsIndexedByIdCategoryNode($idMovedNode))];
        }
        $this->categoryPublishEventExpander->expandWithPublishEvents($importStepResponseTransfer, [
            CategoryEvents::CATEGORY_NODE_PUBLISH => [...$this->categoryTreeReader->getAscendantCategoryNodeIds($nodeIds), ...$subtreeNodeIds],
            ProductCategoryEvents::PRODUCT_CATEGORY_PUBLISH => $this->categoryTreeReader->getProductAbstractIdsByCategoryNodeIds($subtreeNodeIds),
        ]);
    }
}
