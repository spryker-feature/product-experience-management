<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;

class CategoryPublishEventExpander implements CategoryPublishEventExpanderInterface
{
    /**
     * {@inheritDoc}
     */
    public function expandWithPublishEvents(
        ImportStepResponseTransfer $importStepResponseTransfer,
        array $entityIdsIndexedByEventName,
    ): ImportStepResponseTransfer {
        foreach ($entityIdsIndexedByEventName as $eventName => $entityIds) {
            foreach (array_unique($entityIds) as $entityId) {
                $importStepResponseTransfer->addPublishEvent((new ImportPublishEventTransfer())->setEventName($eventName)->setEntityId($entityId));
            }
        }

        return $importStepResponseTransfer;
    }
}
