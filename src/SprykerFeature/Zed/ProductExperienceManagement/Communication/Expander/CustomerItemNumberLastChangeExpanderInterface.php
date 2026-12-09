<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberLastChangeExpanderInterface
{
    /**
     * Every write from the Back Office records who made it and where it came from, so the list shows this
     * change and not the one the storefront or an import made before.
     */
    public function expand(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberTransfer;
}
