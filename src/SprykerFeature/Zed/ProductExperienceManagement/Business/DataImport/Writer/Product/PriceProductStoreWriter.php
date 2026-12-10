<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Product;

use Orm\Zed\Currency\Persistence\SpyCurrency;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProduct;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductDefaultQuery;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductStore;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductStoreQuery;
use Orm\Zed\Store\Persistence\SpyStore;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\PriceGroupReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat\PriceAmountFormatterInterface;

class PriceProductStoreWriter implements PriceProductStoreWriterInterface
{
    public function __construct(
        protected PriceAmountFormatterInterface $priceAmountFormatter,
        protected CurrencyFacadeInterface $currencyFacade,
    ) {
    }

    /**
     * @param array{type: string, store: string, currency: string, net: string|null, gross: string|null}|array<string, mixed> $priceGroup
     */
    public function writePriceProductStore(
        SpyPriceProduct $priceProductEntity,
        SpyStore $storeEntity,
        SpyCurrency $currencyEntity,
        array $priceGroup,
        ?string $priceFormat,
    ): void {
        $fractionDigits = $this->findCurrencyFractionDigits($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_CURRENCY]);

        if ($fractionDigits === null) {
            return;
        }

        $priceProductStoreEntity = SpyPriceProductStoreQuery::create()
            ->filterByFkPriceProduct($priceProductEntity->getIdPriceProduct())
            ->filterByFkStore($storeEntity->getIdStore())
            ->filterByFkCurrency($currencyEntity->getIdCurrency())
            ->findOneOrCreate();

        if ($priceProductStoreEntity->isNew() && !$this->hasPriceAmount($priceGroup)) {
            return;
        }

        $this->mapPriceGroupToPriceProductStoreEntity($priceGroup, $priceProductStoreEntity, $priceFormat, $fractionDigits);

        if ($priceProductStoreEntity->isNew() || $priceProductStoreEntity->isModified()) {
            $priceProductStoreEntity->save();
        }

        $this->ensurePriceProductDefault((int)$priceProductStoreEntity->getIdPriceProductStore());
    }

    /**
     * @param array{type: string, store: string, currency: string, net: string|null, gross: string|null}|array<string, mixed> $priceGroup
     */
    protected function hasPriceAmount(array $priceGroup): bool
    {
        return ($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_GROSS] !== null && $priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_GROSS] !== '') || ($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_NET] !== null && $priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_NET] !== '');
    }

    /**
     * @param array{type: string, store: string, currency: string, net: string|null, gross: string|null}|array<string, mixed> $priceGroup
     */
    protected function mapPriceGroupToPriceProductStoreEntity(
        array $priceGroup,
        SpyPriceProductStore $priceProductStoreEntity,
        ?string $priceFormat,
        int $fractionDigits,
    ): void {
        if ($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_GROSS] !== null) {
            $priceProductStoreEntity->setGrossPrice($this->priceAmountFormatter->parse($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_GROSS], $priceFormat, $fractionDigits));
        }

        if ($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_NET] !== null) {
            $priceProductStoreEntity->setNetPrice($this->priceAmountFormatter->parse($priceGroup[PriceGroupReaderInterface::PRICE_GROUP_KEY_NET], $priceFormat, $fractionDigits));
        }
    }

    protected function ensurePriceProductDefault(int $idPriceProductStore): void
    {
        $priceProductDefaultEntity = SpyPriceProductDefaultQuery::create()
            ->filterByFkPriceProductStore($idPriceProductStore)
            ->findOneOrCreate();

        if ($priceProductDefaultEntity->isNew()) {
            $priceProductDefaultEntity->save();
        }
    }

    protected function findCurrencyFractionDigits(string $currencyCode): ?int
    {
        return $this->currencyFacade->findCurrencyByIsoCode($currencyCode)?->getFractionDigits();
    }
}
