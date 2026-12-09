<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator;

use ArrayObject;
use Generated\Shared\Transfer\ErrorCollectionTransfer;

interface CustomerItemNumberValidatorInterface
{
    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(
        ArrayObject $customerItemNumberTransfers,
        ?ErrorCollectionTransfer $initialErrorCollectionTransfer = null,
    ): ErrorCollectionTransfer;
}
