<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category;

use Generated\Shared\Transfer\ImportStepResponseTransfer;

interface CategoryPublishEventExpanderInterface
{
    /**
     * @param array<string, array<int>> $entityIdsIndexedByEventName
     */
    public function expandWithPublishEvents(
        ImportStepResponseTransfer $importStepResponseTransfer,
        array $entityIdsIndexedByEventName,
    ): ImportStepResponseTransfer;
}
