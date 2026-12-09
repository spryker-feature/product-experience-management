<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Glue\ProductExperienceManagement\CustomerItemNumber\Expander;

use Generated\Shared\Transfer\CustomerTransfer;

interface ConcreteProductsCustomerItemNumberExpanderInterface
{
    /**
     * @param array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer> $concreteProductsRestAttributesTransfers
     *
     * @return array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    public function expand(array $concreteProductsRestAttributesTransfers, ?CustomerTransfer $customerTransfer = null): array;
}
