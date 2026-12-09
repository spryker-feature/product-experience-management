<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Plugin\Router;

use Spryker\Yves\Router\Plugin\RouteProvider\AbstractRouteProviderPlugin;
use Spryker\Yves\Router\Route\RouteCollection;

/**
 * Adds the POST routes `customer-item-number/save` and `customer-item-number/delete` that the PDP item number form calls with AJAX.
 */
class CustomerItemNumberRouteProviderPlugin extends AbstractRouteProviderPlugin
{
    public const string ROUTE_NAME_CUSTOMER_ITEM_NUMBER_SAVE = 'customer-item-number/save';

    protected const string PATTERN_CUSTOMER_ITEM_NUMBER_SAVE = '/customer-item-number/save';

    public const string ROUTE_NAME_CUSTOMER_ITEM_NUMBER_DELETE = 'customer-item-number/delete';

    protected const string PATTERN_CUSTOMER_ITEM_NUMBER_DELETE = '/customer-item-number/delete';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $routeCollection = $this->addCustomerItemNumberSaveRoute($routeCollection);

        return $this->addCustomerItemNumberDeleteRoute($routeCollection);
    }

    /**
     * @uses \SprykerFeature\Yves\ProductExperienceManagement\Controller\CustomerItemNumberController::saveAction()
     */
    protected function addCustomerItemNumberSaveRoute(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildPostRoute(static::PATTERN_CUSTOMER_ITEM_NUMBER_SAVE, 'ProductExperienceManagement', 'CustomerItemNumber', 'saveAction');

        $routeCollection->add(static::ROUTE_NAME_CUSTOMER_ITEM_NUMBER_SAVE, $route);

        return $routeCollection;
    }

    /**
     * @uses \SprykerFeature\Yves\ProductExperienceManagement\Controller\CustomerItemNumberController::deleteAction()
     */
    protected function addCustomerItemNumberDeleteRoute(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildPostRoute(static::PATTERN_CUSTOMER_ITEM_NUMBER_DELETE, 'ProductExperienceManagement', 'CustomerItemNumber', 'deleteAction');

        $routeCollection->add(static::ROUTE_NAME_CUSTOMER_ITEM_NUMBER_DELETE, $route);

        return $routeCollection;
    }
}
