<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberReaderInterface
{
    public function findCustomerItemNumber(int $idCustomerItemNumber): ?CustomerItemNumberTransfer;

    public function findOwnerCustomerItemNumberOfProduct(
        CustomerItemNumberTransfer $customerItemNumberTransfer
    ): ?CustomerItemNumberTransfer;
}
