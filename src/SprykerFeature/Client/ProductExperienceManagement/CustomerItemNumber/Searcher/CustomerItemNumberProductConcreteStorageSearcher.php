<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Searcher;

use Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer;
use Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer;
use Generated\Shared\Transfer\ProductConcretePageSearchTransfer;
use Generated\Shared\Transfer\ProductViewTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander\CustomerItemNumberProductConcreteExpanderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Matcher\CustomerItemNumberSearchTextMatcherInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;
use SprykerFeature\Shared\ProductExperienceManagement\CustomerItemNumber\CustomerItemNumberSearchTextCompactor;

class CustomerItemNumberProductConcreteStorageSearcher implements CustomerItemNumberProductConcreteStorageSearcherInterface
{
    /**
     * @uses \Spryker\Client\Catalog\Plugin\Elasticsearch\ResultFormatter\ProductConcreteCatalogSearchResultFormatterPlugin::NAME
     */
    protected const string RESULT_FORMATTER_KEY = 'ProductConcreteCatalogSearchResultFormatterPlugin';

    public function __construct(
        protected readonly CompanyUserClientInterface $companyUserClient,
        protected readonly CustomerItemNumberOwnerResolverInterface $customerItemNumberOwnerResolver,
        protected readonly CustomerItemNumberSearchTextMatcherInterface $customerItemNumberSearchTextMatcher,
        protected readonly ProductStorageClientInterface $productStorageClient,
        protected readonly LocaleClientInterface $localeClient,
        protected readonly CustomerItemNumberProductConcreteExpanderInterface $customerItemNumberProductConcreteExpander,
    ) {
    }

    /**
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $productConcreteSearchResult
     *
     * @return array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>>
     */
    public function expandProductConcreteSearchResult(
        ProductConcreteCriteriaFilterTransfer $productConcreteCriteriaFilterTransfer,
        array $productConcreteSearchResult,
    ): array {
        if (trim((string)$productConcreteCriteriaFilterTransfer->getSearchString()) === '') {
            return $productConcreteSearchResult;
        }

        $customerItemNumberCollectionTransfer = $this->findCustomerItemNumbers((string)$productConcreteCriteriaFilterTransfer->getSearchString());

        if ($customerItemNumberCollectionTransfer === null) {
            return $this->expandProductConcreteSearchResultWithItemNumbers($productConcreteSearchResult);
        }

        $compactSearchString = CustomerItemNumberSearchTextCompactor::compact((string)$productConcreteCriteriaFilterTransfer->getSearchString());
        $matchedProductConcretePageSearchTransfers = $this->sortByItemNumber(
            $this->getMatchedProductConcretePageSearchTransfers($customerItemNumberCollectionTransfer),
            $compactSearchString,
        );

        // The core runs the name search only when this result is empty: prefix matches alone must not hide the products found by name.
        if (!$this->hasExactMatch($matchedProductConcretePageSearchTransfers, $compactSearchString)) {
            return $this->expandProductConcreteSearchResultWithItemNumbers($productConcreteSearchResult);
        }

        $productConcretePageSearchTransfers = $this->mergeProductConcretePageSearchTransfers(
            $matchedProductConcretePageSearchTransfers,
            $productConcreteSearchResult[static::RESULT_FORMATTER_KEY] ?? [],
        );
        // The limit comes from the request query; the transfer is not strict, so it can hold a numeric string.
        $limit = (int)$productConcreteCriteriaFilterTransfer->getLimit();

        if ($limit > 0) {
            $productConcretePageSearchTransfers = array_slice($productConcretePageSearchTransfers, 0, $limit);
        }

        $productConcreteSearchResult[static::RESULT_FORMATTER_KEY] = $productConcretePageSearchTransfers;

        return $this->expandProductConcreteSearchResultWithItemNumbers($productConcreteSearchResult);
    }

    /**
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $productConcreteSearchResult
     *
     * @return array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>>
     */
    public function expandProductConcreteSearchResultWithItemNumbers(array $productConcreteSearchResult): array
    {
        if (!isset($productConcreteSearchResult[static::RESULT_FORMATTER_KEY])) {
            return $productConcreteSearchResult;
        }

        // A product found by SKU or name also shows the item number of the owner: one search request by IDs for the products without one.
        $productConcreteSearchResult[static::RESULT_FORMATTER_KEY] = $this->customerItemNumberProductConcreteExpander
            ->expandProductConcretePageSearchTransfers($productConcreteSearchResult[static::RESULT_FORMATTER_KEY]);

        return $productConcreteSearchResult;
    }

    protected function findCustomerItemNumbers(string $searchString): ?CustomerItemNumberCollectionTransfer
    {
        $companyUserTransfer = $this->companyUserClient->findCompanyUser();

        if ($companyUserTransfer === null) {
            return null;
        }

        $ownerKey = $this->customerItemNumberOwnerResolver->findOwnerKey($companyUserTransfer);

        if ($ownerKey === null) {
            return null;
        }

        $customerItemNumberCollectionTransfers = $this->customerItemNumberSearchTextMatcher->findCustomerItemNumbersBySearchTexts($ownerKey, [$searchString]);

        return $customerItemNumberCollectionTransfers[$this->customerItemNumberSearchTextMatcher->normalizeSearchText($searchString)] ?? null;
    }

    /**
     * @return list<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>
     */
    protected function getMatchedProductConcretePageSearchTransfers(CustomerItemNumberCollectionTransfer $customerItemNumberCollectionTransfer): array
    {
        $itemNumbersByIdProductConcrete = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $itemNumbersByIdProductConcrete[$customerItemNumberTransfer->getIdProductConcreteOrFail()] = $customerItemNumberTransfer->getItemNumberOrFail();
        }

        // One storage read for all matches; a product that is not in the store (or is restricted) is not returned.
        $productViewTransfers = $this->productStorageClient->getProductConcreteViewTransfers(
            array_keys($itemNumbersByIdProductConcrete),
            $this->localeClient->getCurrentLocale(),
        );
        $productViewTransfersByIdProductConcrete = [];

        foreach ($productViewTransfers as $productViewTransfer) {
            $productViewTransfersByIdProductConcrete[(int)$productViewTransfer->getIdProductConcrete()] = $productViewTransfer;
        }

        $productConcretePageSearchTransfers = [];

        foreach ($itemNumbersByIdProductConcrete as $idProductConcrete => $itemNumber) {
            if (!isset($productViewTransfersByIdProductConcrete[$idProductConcrete])) {
                continue;
            }

            $productConcretePageSearchTransfers[] = $this->mapProductViewTransferToProductConcretePageSearchTransfer(
                $productViewTransfersByIdProductConcrete[$idProductConcrete],
                new ProductConcretePageSearchTransfer(),
            )->setCustomerItemNumber($itemNumber);
        }

        return $productConcretePageSearchTransfers;
    }

    /**
     * @param list<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer> $productConcretePageSearchTransfers
     *
     * @return list<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer> The exact match first, then the prefix matches in natural order, like the search suggestions.
     */
    protected function sortByItemNumber(array $productConcretePageSearchTransfers, string $compactSearchString): array
    {
        usort(
            $productConcretePageSearchTransfers,
            function (ProductConcretePageSearchTransfer $first, ProductConcretePageSearchTransfer $second) use ($compactSearchString): int {
                $isFirstExactMatch = $this->isExactMatch($first, $compactSearchString);
                $isSecondExactMatch = $this->isExactMatch($second, $compactSearchString);

                if ($isFirstExactMatch !== $isSecondExactMatch) {
                    return $isFirstExactMatch ? -1 : 1;
                }

                return strnatcasecmp((string)$first->getCustomerItemNumber(), (string)$second->getCustomerItemNumber());
            },
        );

        return $productConcretePageSearchTransfers;
    }

    /**
     * @param list<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer> $productConcretePageSearchTransfers
     */
    protected function hasExactMatch(array $productConcretePageSearchTransfers, string $compactSearchString): bool
    {
        return $productConcretePageSearchTransfers !== [] && $this->isExactMatch($productConcretePageSearchTransfers[0], $compactSearchString);
    }

    protected function isExactMatch(ProductConcretePageSearchTransfer $productConcretePageSearchTransfer, string $compactSearchString): bool
    {
        return CustomerItemNumberSearchTextCompactor::compact((string)$productConcretePageSearchTransfer->getCustomerItemNumber()) === $compactSearchString;
    }

    /**
     * @param list<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer> $matchedProductConcretePageSearchTransfers
     * @param array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer> $productConcretePageSearchTransfers
     *
     * @return list<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>
     */
    protected function mergeProductConcretePageSearchTransfers(
        array $matchedProductConcretePageSearchTransfers,
        array $productConcretePageSearchTransfers
    ): array {
        $matchedProductConcreteIds = [];

        foreach ($matchedProductConcretePageSearchTransfers as $matchedProductConcretePageSearchTransfer) {
            $matchedProductConcreteIds[$matchedProductConcretePageSearchTransfer->getFkProduct()] = true;
        }

        foreach ($productConcretePageSearchTransfers as $productConcretePageSearchTransfer) {
            if (isset($matchedProductConcreteIds[$productConcretePageSearchTransfer->getFkProduct()])) {
                continue;
            }

            $matchedProductConcretePageSearchTransfers[] = $productConcretePageSearchTransfer;
        }

        return $matchedProductConcretePageSearchTransfers;
    }

    protected function mapProductViewTransferToProductConcretePageSearchTransfer(
        ProductViewTransfer $productViewTransfer,
        ProductConcretePageSearchTransfer $productConcretePageSearchTransfer,
    ): ProductConcretePageSearchTransfer {
        // The same mapping as the core storage search, so the autocomplete gets the same data (name, images, prices) for every row.
        return $productConcretePageSearchTransfer
            ->fromArray($productViewTransfer->toArray(), true)
            ->setFkProduct($productViewTransfer->getIdProductConcrete())
            ->setFkProductAbstract($productViewTransfer->getIdProductAbstract())
            ->setSku($productViewTransfer->getSku());
    }
}
