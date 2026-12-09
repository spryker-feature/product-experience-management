<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader;

use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;

interface CustomerItemNumberReaderInterface
{
    public function getCustomerItemNumberCollection(
        CustomerItemNumberCriteriaTransfer $customerItemNumberCriteriaTransfer,
    ): CustomerItemNumberCollectionTransfer;

    /**
     * @param list<int> $customerItemNumberIds
     *
     * @return array<int, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function getCustomerItemNumbersIndexedById(array $customerItemNumberIds): array;
}
