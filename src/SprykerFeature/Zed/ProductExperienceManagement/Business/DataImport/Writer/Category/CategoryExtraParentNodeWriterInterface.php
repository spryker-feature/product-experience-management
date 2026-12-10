<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Generated\Shared\Transfer\ImportStepResponseTransfer;

interface CategoryExtraParentNodeWriterInterface
{
    public const int NODE_ORDER_EXTRA_PARENT = 0;

    /**
     * @param array<int> $extraParentNodeIds
     * @param array<int> $movedNodeIds
     *
     * @return array<int>
     */
    public function syncExtraParentNodes(
        int $idCategory,
        array $extraParentNodeIds,
        ImportStepResponseTransfer $importStepResponseTransfer,
        array &$movedNodeIds
    ): array;
}
