<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Currency\Persistence\SpyCurrency;
use Orm\Zed\Currency\Persistence\SpyCurrencyQuery;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProduct;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\Store\Persistence\SpyStore;
use Orm\Zed\Store\Persistence\SpyStoreQuery;
use Spryker\Zed\PriceProduct\Dependency\PriceProductEvents;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\PriceGroupReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Product\PriceProductStoreWriterInterface;

class ProductConcretePriceStoreStep extends AbstractProductImportStep
{
    protected const string PRICE_PRODUCT_CACHE_KEY_FORMAT = '%d:%s';

    /**
     * @var array<string, int|null>
     */
    protected static array $productConcreteIdCache = [];

    /**
     * @var array<string, \Orm\Zed\PriceProduct\Persistence\SpyPriceProduct|null>
     */
    protected static array $priceProductCache = [];

    /**
     * @var array<string, \Orm\Zed\Store\Persistence\SpyStore|null>
     */
    protected static array $storeCache = [];

    /**
     * @var array<string, \Orm\Zed\Currency\Persistence\SpyCurrency|null>
     */
    protected static array $currencyCache = [];

    public function __construct(
        protected PriceGroupReaderInterface $priceGroupReader,
        protected PriceProductStoreWriterInterface $priceProductStoreWriter,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productConcreteIdCache = [];
        static::$priceProductCache = [];
        static::$storeCache = [];
        static::$currencyCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $processedProductIds = [];
        $priceFormat = $importStepRequestTransfer->getImportJobConfiguration()[ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY][ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY] ?? null;

        foreach ($rows as $row) {
            if (!$this->isConcreteRow($row)) {
                continue;
            }

            $priceGroups = $this->priceGroupReader->getPriceGroups($row);

            if ($priceGroups === []) {
                continue;
            }

            $idProduct = $this->findProductConcreteId($this->getConcreteSku($row));

            if ($idProduct === null) {
                continue;
            }

            $this->writePriceProductStores($idProduct, $priceGroups, $priceFormat);
            $processedProductIds[] = $idProduct;
        }

        $this->addPublishEvents($processedProductIds, $response);

        return $response;
    }

    /**
     * @param array<string, array{type: string, store: string, currency: string, net: string|null, gross: string|null}> $priceGroups
     */
    protected function writePriceProductStores(int $idProduct, array $priceGroups, ?string $priceFormat): void
    {
        foreach ($priceGroups as $priceGroup) {
            $priceProductEntity = $this->findPriceProductEntity($idProduct, $priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_TYPE]);
            $storeEntity = $this->findStore($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_STORE]);
            $currencyEntity = $this->findCurrency($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_CURRENCY]);

            if ($priceProductEntity === null || $storeEntity === null || $currencyEntity === null) {
                continue;
            }

            $this->priceProductStoreWriter->writePriceProductStore($priceProductEntity, $storeEntity, $currencyEntity, $priceGroup, $priceFormat);
        }
    }

    protected function findStore(string $storeName): ?SpyStore
    {
        if (!array_key_exists($storeName, static::$storeCache)) {
            static::$storeCache[$storeName] = SpyStoreQuery::create()
                ->filterByName($storeName)
                ->findOne();
        }

        return static::$storeCache[$storeName];
    }

    protected function findCurrency(string $currencyCode): ?SpyCurrency
    {
        if (!array_key_exists($currencyCode, static::$currencyCache)) {
            static::$currencyCache[$currencyCode] = SpyCurrencyQuery::create()
                ->filterByCode($currencyCode)
                ->findOne();
        }

        return static::$currencyCache[$currencyCode];
    }

    protected function findPriceProductEntity(int $idProduct, string $priceTypeName): ?SpyPriceProduct
    {
        $cacheKey = sprintf(static::PRICE_PRODUCT_CACHE_KEY_FORMAT, $idProduct, $priceTypeName);

        if (!array_key_exists($cacheKey, static::$priceProductCache)) {
            /** @var \Orm\Zed\PriceProduct\Persistence\SpyPriceProductQuery $priceProductQuery */
            $priceProductQuery = SpyPriceProductQuery::create()
                ->filterByFkProduct($idProduct)
                ->usePriceTypeQuery()
                    ->filterByName($priceTypeName)
                ->endUse();
            static::$priceProductCache[$cacheKey] = $priceProductQuery->findOne();
        }

        return static::$priceProductCache[$cacheKey];
    }

    protected function findProductConcreteId(string $concreteSku): ?int
    {
        if (!array_key_exists($concreteSku, static::$productConcreteIdCache)) {
            static::$productConcreteIdCache[$concreteSku] = SpyProductQuery::create()
                ->filterBySku($concreteSku)
                ->findOne()
                ?->getIdProduct();
        }

        return static::$productConcreteIdCache[$concreteSku];
    }

    /**
     * @param array<int|null> $productIds
     */
    protected function addPublishEvents(array $productIds, ImportStepResponseTransfer $response): void
    {
        foreach (array_unique(array_filter($productIds)) as $idProduct) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(PriceProductEvents::PRICE_CONCRETE_PUBLISH)->setEntityId($idProduct),
            );
        }
    }
}
