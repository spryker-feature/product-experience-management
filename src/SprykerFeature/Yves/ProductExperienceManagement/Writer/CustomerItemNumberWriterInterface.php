<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Writer;

use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;

interface CustomerItemNumberWriterInterface
{
    public function saveCustomerItemNumber(int $idProductConcrete, string $itemNumber): CustomerItemNumberCollectionResponseTransfer;

    public function deleteCustomerItemNumber(int $idProductConcrete): CustomerItemNumberCollectionResponseTransfer;
}
