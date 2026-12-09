<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Service\ProductExperienceManagement;

use Spryker\Service\Kernel\AbstractBundleConfig;

/**
 * @method \SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig getSharedConfig()
 */
class ProductExperienceManagementConfig extends AbstractBundleConfig
{
    /**
     * Specification:
     * - Returns the owner level of customer item numbers from the shared module config.
     *
     * @api
     */
    public function getCustomerItemNumberOwnerLevel(): string
    {
        return $this->getSharedConfig()->getCustomerItemNumberOwnerLevel();
    }
}
