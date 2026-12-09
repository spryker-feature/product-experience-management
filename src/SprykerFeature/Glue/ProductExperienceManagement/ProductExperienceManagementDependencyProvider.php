<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Glue\ProductExperienceManagement;

use Spryker\Glue\Kernel\AbstractBundleDependencyProvider;
use Spryker\Glue\Kernel\Container;

class ProductExperienceManagementDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT = 'CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT';

    public function provideDependencies(Container $container): Container
    {
        $container = parent::provideDependencies($container);
        $container = $this->addProductExperienceManagementClient($container);

        return $container;
    }

    protected function addProductExperienceManagementClient(Container $container): Container
    {
        $container->set(static::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, function (Container $container) {
            return $container->getLocator()->productExperienceManagement()->client();
        });

        return $container;
    }
}
