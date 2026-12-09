<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Glue\ProductExperienceManagement\StorefrontApi\Contract;

use Codeception\Test\Unit;
use Spryker\Glue\CatalogSearchRestApi\CatalogSearchRestApiConfig;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group ProductExperienceManagement
 * @group StorefrontApi
 * @group Contract
 * @group CustomerRequestParameterTest
 * Add your own group annotations below this line
 */
class CustomerRequestParameterTest extends Unit
{
    public function testTheSearchRequestParameterOfTheCustomerHasTheSameNameInTheProvidersAndInTheSearchPlugins(): void
    {
        // Arrange
        $nameGivenByTheProviders = CatalogSearchRestApiConfig::REQUEST_PARAMETER_CUSTOMER;

        // Act
        $nameReadByTheSearchPlugins = ProductExperienceManagementConfig::REQUEST_PARAMETER_CUSTOMER;

        // Assert
        $this->assertSame($nameGivenByTheProviders, $nameReadByTheSearchPlugins);
    }
}
