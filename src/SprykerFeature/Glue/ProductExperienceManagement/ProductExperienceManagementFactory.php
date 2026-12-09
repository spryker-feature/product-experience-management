<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Glue\ProductExperienceManagement;

use Spryker\Glue\Kernel\AbstractFactory;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Glue\ProductExperienceManagement\CustomerItemNumber\Expander\ConcreteProductsCustomerItemNumberExpander;
use SprykerFeature\Glue\ProductExperienceManagement\CustomerItemNumber\Expander\ConcreteProductsCustomerItemNumberExpanderInterface;

class ProductExperienceManagementFactory extends AbstractFactory
{
    public function createConcreteProductsCustomerItemNumberExpander(): ConcreteProductsCustomerItemNumberExpanderInterface
    {
        return new ConcreteProductsCustomerItemNumberExpander(
            $this->getProductExperienceManagementClient(),
        );
    }

    public function getProductExperienceManagementClient(): ProductExperienceManagementClientInterface
    {
        return $this->getProvidedDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT);
    }
}
