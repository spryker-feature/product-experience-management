<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Shared\ProductExperienceManagement\Plugin\Permission;

use Spryker\Shared\PermissionExtension\Dependency\Plugin\PermissionPluginInterface;

/**
 * For Zed & Client PermissionDependencyProvider::getPermissionPlugins() registration.
 */
class ManageCustomerItemNumbersPermissionPlugin implements PermissionPluginInterface
{
    /**
     * Specification:
     * - Allows a company user to create, change and delete the customer item numbers of the owner of the company user.
     *
     * @api
     */
    public const string KEY = 'ManageCustomerItemNumbersPermissionPlugin';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getKey(): string
    {
        return static::KEY;
    }
}
