<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\Catalog;

use Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer;
use Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchPluginInterface;
use Spryker\Client\Kernel\AbstractPlugin;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberProductConcreteStorageSearchPlugin extends AbstractPlugin implements ProductConcreteStorageSearchPluginInterface
{
    public function __construct(protected readonly ProductConcreteStorageSearchPluginInterface $productConcreteStorageSearchPlugin)
    {
    }

    /**
     * {@inheritDoc}
     * - Returns the answer of the decorated plugin.
     *
     * @api
     */
    public function isApplicable(ProductConcreteCriteriaFilterTransfer $productConcreteCriteriaFilterTransfer): bool
    {
        return $this->productConcreteStorageSearchPlugin->isApplicable($productConcreteCriteriaFilterTransfer);
    }

    /**
     * {@inheritDoc}
     * - Runs the exact lookup of the decorated plugin.
     * - Finds the customer item numbers of the owner of the current company user that are equal to the search string or start with it.
     * - Puts the matched product concretes in front of the decorated result, the exact match first, and sets `customerItemNumber` on them.
     * - Removes a product concrete of the decorated result that is also matched by item number, and cuts the result to `limit` when set.
     * - Sets `customerItemNumber` also on the other product concretes of the result (for example the SKU match) that have an item number
     *   of the owner: one search request by IDs for these products.
     * - Skips a matched product concrete that is not in storage for the current store and locale.
     * - Returns the decorated result unchanged without a company user, an owner key, an owner flag or a match.
     *
     * @api
     */
    public function searchProductConcretes(ProductConcreteCriteriaFilterTransfer $productConcreteCriteriaFilterTransfer): array
    {
        return $this->getFactory()
            ->createCustomerItemNumberProductConcreteStorageSearcher()
            ->expandProductConcreteSearchResult(
                $productConcreteCriteriaFilterTransfer,
                $this->productConcreteStorageSearchPlugin->searchProductConcretes($productConcreteCriteriaFilterTransfer),
            );
    }

    /**
     * {@inheritDoc}
     * - Returns the result of the decorated plugin. The core runs it only when `searchProductConcretes()` found nothing.
     * - Sets `customerItemNumber` on each product concrete that has an item number of the owner of the current company user
     *   (one owner flag read and one search request by IDs; nothing without a company user).
     *
     * @api
     *
     * @param array<array<mixed>> $abstractSearchResults
     */
    public function searchProductConcretesByAbstractSearchResults(array $abstractSearchResults): array
    {
        return $this->getFactory()
            ->createCustomerItemNumberProductConcreteStorageSearcher()
            ->expandProductConcreteSearchResultWithItemNumbers(
                $this->productConcreteStorageSearchPlugin->searchProductConcretesByAbstractSearchResults($abstractSearchResults),
            );
    }
}
