<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business;

use Codeception\Test\Unit;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ProductExperienceManagementConfigTest
 * Add your own group annotations below this line
 */
class ProductExperienceManagementConfigTest extends Unit
{
    protected const int DEFAULT_CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER = 20000;

    protected const string CONFIGURED_CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER = '250';

    public function testReturnsTheDefaultLimitPerOwnerWhenNoValueIsConfigured(): void
    {
        // Act
        $limit = $this->createConfigWithModuleConfigValue(null)->getCustomerItemNumberLimitPerOwner();

        // Assert
        $this->assertSame(static::DEFAULT_CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER, $limit);
    }

    /**
     * The Configuration module hands stored values over as strings, so the getter has to cast.
     */
    public function testReturnsTheLimitPerOwnerConfiguredInTheBackOffice(): void
    {
        // Act
        $limit = $this->createConfigWithModuleConfigValue(static::CONFIGURED_CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER)
            ->getCustomerItemNumberLimitPerOwner();

        // Assert
        $this->assertSame((int)static::CONFIGURED_CUSTOMER_ITEM_NUMBER_LIMIT_PER_OWNER, $limit);
    }

    protected function createConfigWithModuleConfigValue(?string $value): ProductExperienceManagementConfig
    {
        return new class ($value) extends ProductExperienceManagementConfig {
            public function __construct(protected ?string $value)
            {
            }

            /**
             * @param mixed|null $default
             * @param array<\Generated\Shared\Transfer\ConfigurationScopeTransfer> $configurationScopes
             */
            protected function getModuleConfig(string $key, $default = null, array $configurationScopes = []): mixed
            {
                return $this->value ?? $default;
            }
        };
    }
}
