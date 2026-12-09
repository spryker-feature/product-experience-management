<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\Search;

use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberProductConcreteCatalogSearchResultFormatterPlugin extends AbstractPlugin implements ResultFormatterPluginInterface
{
    public function __construct(protected readonly ResultFormatterPluginInterface $productConcreteCatalogSearchResultFormatterPlugin)
    {
    }

    /**
     * {@inheritDoc}
     * - Returns the name of the decorated formatter, so the result keeps its key.
     *
     * @api
     */
    public function getName(): string
    {
        return (string)$this->productConcreteCatalogSearchResultFormatterPlugin->getName();
    }

    /**
     * {@inheritDoc}
     * - Formats the result with the decorated formatter.
     * - Sets `ProductConcretePageSearchTransfer.customerItemNumber` on each product concrete that `CustomerItemNumberSearchQueryExpanderPlugin` matched.
     * - Reads the matched item numbers from the named queries of the hits: no extra request for them.
     * - Sets `customerItemNumber` also on the other product concretes (for example found by SKU or name) that have an item number
     *   of the owner of the current company user: one owner flag read and one search request by IDs; nothing without a company user.
     *
     * @api
     *
     * @param mixed $searchResult
     * @param array<string, mixed> $requestParameters
     */
    public function formatResult($searchResult, array $requestParameters = []): mixed
    {
        return $this->getFactory()
            ->createCustomerItemNumberProductConcreteSearchResultExpander()
            ->expandProductConcreteSearchResult(
                $this->productConcreteCatalogSearchResultFormatterPlugin->formatResult($searchResult, $requestParameters),
                $searchResult,
            );
    }
}
