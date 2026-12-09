<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Service\ProductExperienceManagement;

use Spryker\Service\Kernel\AbstractServiceFactory;
use SprykerFeature\Service\ProductExperienceManagement\Owner\CustomerItemNumberOwnerBuilder;
use SprykerFeature\Service\ProductExperienceManagement\Owner\CustomerItemNumberOwnerBuilderInterface;

/**
 * @method \SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementConfig getConfig()
 */
class ProductExperienceManagementServiceFactory extends AbstractServiceFactory
{
    public function createCustomerItemNumberOwnerBuilder(): CustomerItemNumberOwnerBuilderInterface
    {
        return new CustomerItemNumberOwnerBuilder($this->getConfig());
    }
}
