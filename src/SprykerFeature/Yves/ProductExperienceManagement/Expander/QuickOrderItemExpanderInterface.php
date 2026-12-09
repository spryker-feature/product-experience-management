<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Expander;

interface QuickOrderItemExpanderInterface
{
    /**
     * @param list<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return list<\Generated\Shared\Transfer\QuickOrderItemTransfer>
     */
    public function expandQuickOrderItems(array $quickOrderItemTransfers): array;
}
