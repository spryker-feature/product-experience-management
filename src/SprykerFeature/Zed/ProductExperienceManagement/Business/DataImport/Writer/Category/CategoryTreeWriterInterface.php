<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Orm\Zed\Category\Persistence\SpyCategoryNode;

interface CategoryTreeWriterInterface
{
    public function createNode(int $idCategory, ?int $idParentCategoryNode, bool $isMain, int $nodeOrder): SpyCategoryNode;

    public function moveSubtree(SpyCategoryNode $nodeEntity, int $idNewParentCategoryNode): void;

    /**
     * @return array<int>
     */
    public function deleteNode(SpyCategoryNode $nodeEntity): array;
}
