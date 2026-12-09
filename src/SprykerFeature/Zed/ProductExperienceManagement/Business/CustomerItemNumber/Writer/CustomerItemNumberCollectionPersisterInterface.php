<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use ArrayObject;
use Closure;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;

interface CustomerItemNumberCollectionPersisterInterface
{
    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     * @param \Closure(\Generated\Shared\Transfer\CustomerItemNumberTransfer): (\Generated\Shared\Transfer\CustomerItemNumberTransfer|null) $writeCallback
     */
    public function persist(
        ArrayObject $customerItemNumberTransfers,
        ErrorCollectionTransfer $errorCollectionTransfer,
        ?bool $isTransactional,
        Closure $writeCallback,
    ): CustomerItemNumberCollectionResponseTransfer;
}
