<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Category\Persistence\SpyCategoryNode;

interface CategoryNodeWriterInterface
{
    /**
     * @param array<int> $extraParentNodeIds
     */
    public function createNodes(
        int $idCategory,
        ?int $idParentCategoryNode,
        int $nodeOrder,
        array $extraParentNodeIds,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): SpyCategoryNode;

    /**
     * @param array<int>|null $extraParentNodeIds
     */
    public function updateNodes(
        int $idCategoryNode,
        ?int $idParentCategoryNode,
        ?int $nodeOrder,
        ?array $extraParentNodeIds,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): void;
}
