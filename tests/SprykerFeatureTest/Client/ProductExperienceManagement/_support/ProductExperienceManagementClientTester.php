<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerFeatureTest\Client\ProductExperienceManagement;

use Codeception\Actor;
use Spryker\Shared\Kernel\AbstractSharedConfig;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementConfig as ServiceProductExperienceManagementConfig;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementService;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceFactory;

/**
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method \Codeception\Lib\Friend haveFriend($name, $actorClass = null)
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface getClient()
 *
 * @SuppressWarnings(PHPMD)
 */
class ProductExperienceManagementClientTester extends Actor
{
    use _generated\ProductExperienceManagementClientTesterActions;

    public function mockCustomerItemNumberOwnerLevel(string $ownerLevel): void
    {
        $sharedConfig = $this->mockSharedConfigMethod('getCustomerItemNumberOwnerLevel', $ownerLevel, 'ProductExperienceManagement');
        assert($sharedConfig instanceof AbstractSharedConfig);

        $serviceConfig = new ServiceProductExperienceManagementConfig();
        $serviceConfig->setSharedConfig($sharedConfig);

        $serviceFactory = new ProductExperienceManagementServiceFactory();
        $serviceFactory->setConfig($serviceConfig);

        $service = new ProductExperienceManagementService();
        $service->setFactory($serviceFactory);

        $this->setDependency(ProductExperienceManagementDependencyProvider::SERVICE_PRODUCT_EXPERIENCE_MANAGEMENT, $service);
    }
}
