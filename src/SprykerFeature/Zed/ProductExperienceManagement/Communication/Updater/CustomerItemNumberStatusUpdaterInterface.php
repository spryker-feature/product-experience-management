<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Updater;

use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberStatusUpdaterInterface
{
    public function activate(int $idCustomerItemNumber): CustomerItemNumberCollectionResponseTransfer;

    public function deactivate(int $idCustomerItemNumber): CustomerItemNumberCollectionResponseTransfer;

    public function update(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberCollectionResponseTransfer;
}
