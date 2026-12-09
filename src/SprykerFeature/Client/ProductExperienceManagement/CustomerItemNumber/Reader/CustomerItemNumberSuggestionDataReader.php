<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Client\Store\StoreClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper\CustomerItemNumberMatchNameMapper;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberCompanyUserFinderInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Owner\CustomerItemNumberOwnerResolverInterface;

/**
 * Finds the buyer's own item number for product suggestions that the search text did not match by item number
 * (found by SKU or name), so every suggestion of a numbered product shows the number.
 */
class CustomerItemNumberSuggestionDataReader implements CustomerItemNumberSuggestionDataReaderInterface
{
    protected const string TYPE_PRODUCT_ABSTRACT = 'product_abstract';

    protected const string TYPE_PRODUCT_CONCRETE = 'product_concrete';

    protected const string KEY_ID_PRODUCT_ABSTRACT = 'id_product_abstract';

    /**
     * @uses \Spryker\Zed\ProductPageSearch\Business\DataMapper\ProductConcreteSearchDataMapper::KEY_ID_PRODUCT
     */
    protected const string KEY_ID_PRODUCT_CONCRETE = 'id_product';

    /**
     * @uses \Spryker\Client\ProductStorage\Storage\ProductAbstractStorageReader::KEY_ATTRIBUTE_MAP
     */
    protected const string KEY_ATTRIBUTE_MAP = 'attribute_map';

    /**
     * @uses \Spryker\Client\ProductStorage\Filter\ProductAbstractAttributeMapRestrictionFilter::KEY_PRODUCT_CONCRETE_IDS
     */
    protected const string KEY_PRODUCT_CONCRETE_IDS = 'product_concrete_ids';

    public function __construct(
        protected readonly CustomerItemNumberCompanyUserFinderInterface $customerItemNumberCompanyUserFinder,
        protected readonly CustomerItemNumberOwnerResolverInterface $customerItemNumberOwnerResolver,
        protected readonly CustomerItemNumberOwnerFlagReaderInterface $customerItemNumberOwnerFlagReader,
        protected readonly CustomerItemNumberReaderInterface $customerItemNumberReader,
        protected readonly ProductStorageClientInterface $productStorageClient,
        protected readonly LocaleClientInterface $localeClient,
        protected readonly StoreClientInterface $storeClient,
    ) {
    }

    /**
     * @param array<string, mixed> $suggestionsByType
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, array<int|string, array<string, string|int>>>
     */
    public function getSuggestionDataByType(array $suggestionsByType, string $searchText, array $requestParameters = []): array
    {
        $abstractIdsByPosition = $this->getIdsByPosition($suggestionsByType[static::TYPE_PRODUCT_ABSTRACT] ?? [], static::KEY_ID_PRODUCT_ABSTRACT);
        $concreteIdsByPosition = $this->getIdsByPosition($suggestionsByType[static::TYPE_PRODUCT_CONCRETE] ?? [], static::KEY_ID_PRODUCT_CONCRETE);
        $companyUserTransfer = $this->findCompanyUserWithItemNumbers($abstractIdsByPosition + $concreteIdsByPosition, $requestParameters);

        if ($companyUserTransfer === null) {
            return [];
        }

        // One storage read gives the variants of all abstract suggestions (concrete SKU => ID).
        $productConcreteIdsBySkuByIdProductAbstract = $this->getProductConcreteIdsBySkuByIdProductAbstract(array_values($abstractIdsByPosition));
        $productConcreteIds = array_values($concreteIdsByPosition);

        foreach ($productConcreteIdsBySkuByIdProductAbstract as $productConcreteIdsBySku) {
            $productConcreteIds = [...$productConcreteIds, ...array_values($productConcreteIdsBySku)];
        }

        $suggestionDataByIdProductConcrete = $this->getSuggestionDataByIdProductConcrete($companyUserTransfer, $productConcreteIds);

        if ($suggestionDataByIdProductConcrete === []) {
            return [];
        }

        $suggestionDataByType = [];

        foreach ($concreteIdsByPosition as $position => $idProductConcrete) {
            if (isset($suggestionDataByIdProductConcrete[$idProductConcrete])) {
                $suggestionDataByType[static::TYPE_PRODUCT_CONCRETE][$position] = $suggestionDataByIdProductConcrete[$idProductConcrete];
            }
        }

        foreach ($abstractIdsByPosition as $position => $idProductAbstract) {
            $suggestionData = $this->findSuggestionDataOfVariant(
                $productConcreteIdsBySkuByIdProductAbstract[$idProductAbstract] ?? [],
                $suggestionDataByIdProductConcrete,
                mb_strtolower(trim($searchText)),
            );

            if ($suggestionData !== null) {
                $suggestionDataByType[static::TYPE_PRODUCT_ABSTRACT][$position] = $suggestionData;
            }
        }

        return $suggestionDataByType;
    }

    /**
     * @return array<int|string, int>
     */
    protected function getIdsByPosition(mixed $suggestions, string $idKey): array
    {
        $idsByPosition = [];

        foreach (is_array($suggestions) ? $suggestions : [] as $position => $suggestion) {
            if (is_array($suggestion) && isset($suggestion[$idKey])) {
                $idsByPosition[$position] = (int)$suggestion[$idKey];
            }
        }

        return $idsByPosition;
    }

    /**
     * @param array<int|string, int> $productIds
     * @param array<string, mixed> $requestParameters
     */
    protected function findCompanyUserWithItemNumbers(array $productIds, array $requestParameters): ?CompanyUserTransfer
    {
        if ($productIds === []) {
            return null;
        }

        $companyUserTransfer = $this->customerItemNumberCompanyUserFinder->findCompanyUser($requestParameters);

        if ($companyUserTransfer === null) {
            return null;
        }

        $ownerKey = $this->customerItemNumberOwnerResolver->findOwnerKey($companyUserTransfer);

        // Most owners have no numbers: one flag read, and no product storage read for them.
        if ($ownerKey === null || !$this->customerItemNumberOwnerFlagReader->hasOwnerFlag($ownerKey)) {
            return null;
        }

        return $companyUserTransfer;
    }

    /**
     * @param list<int> $productAbstractIds
     *
     * @return array<int, array<string, int>>
     */
    protected function getProductConcreteIdsBySkuByIdProductAbstract(array $productAbstractIds): array
    {
        if ($productAbstractIds === []) {
            return [];
        }

        $productAbstractStorageData = $this->productStorageClient->getBulkProductAbstractStorageDataByProductAbstractIdsForLocaleNameAndStore(
            array_values(array_unique($productAbstractIds)),
            $this->localeClient->getCurrentLocale(),
            $this->storeClient->getCurrentStore()->getNameOrFail(),
        );
        $productConcreteIdsBySkuByIdProductAbstract = [];

        foreach ($productAbstractStorageData as $idProductAbstract => $productAbstractData) {
            $productConcreteIds = $productAbstractData[static::KEY_ATTRIBUTE_MAP][static::KEY_PRODUCT_CONCRETE_IDS] ?? [];
            $productConcreteIdsBySkuByIdProductAbstract[(int)$idProductAbstract] = array_map('intval', is_array($productConcreteIds) ? $productConcreteIds : []);
        }

        return $productConcreteIdsBySkuByIdProductAbstract;
    }

    /**
     * @param list<int> $productConcreteIds
     *
     * @return array<int, array<string, string|int>>
     */
    protected function getSuggestionDataByIdProductConcrete(CompanyUserTransfer $companyUserTransfer, array $productConcreteIds): array
    {
        if ($productConcreteIds === []) {
            return [];
        }

        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setCompanyUser($companyUserTransfer)
                    ->setProductConcreteIds($productConcreteIds),
            ),
        );
        $suggestionDataByIdProductConcrete = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            // Matched length 0: the number is the buyer's own, not a match of the search text, so nothing is highlighted.
            $suggestionDataByIdProductConcrete[$customerItemNumberTransfer->getIdProductConcreteOrFail()] = [
                CustomerItemNumberMatchNameMapper::KEY_ITEM_NUMBER => $customerItemNumberTransfer->getItemNumberOrFail(),
                CustomerItemNumberMatchNameMapper::KEY_SKU => $customerItemNumberTransfer->getSkuOrFail(),
                CustomerItemNumberMatchNameMapper::KEY_MATCHED_LENGTH => 0,
            ];
        }

        return $suggestionDataByIdProductConcrete;
    }

    /**
     * @param array<string, int> $productConcreteIdsBySku
     * @param array<int, array<string, string|int>> $suggestionDataByIdProductConcrete
     *
     * @return array<string, string|int>|null The variant whose SKU is the search text, else the first variant with a number.
     */
    protected function findSuggestionDataOfVariant(
        array $productConcreteIdsBySku,
        array $suggestionDataByIdProductConcrete,
        string $normalizedSearchText
    ): ?array {
        $firstSuggestionData = null;

        foreach ($productConcreteIdsBySku as $sku => $idProductConcrete) {
            $suggestionData = $suggestionDataByIdProductConcrete[$idProductConcrete] ?? null;

            if ($suggestionData === null) {
                continue;
            }

            if (mb_strtolower((string)$sku) === $normalizedSearchText) {
                return $suggestionData;
            }

            $firstSuggestionData ??= $suggestionData;
        }

        return $firstSuggestionData;
    }
}
