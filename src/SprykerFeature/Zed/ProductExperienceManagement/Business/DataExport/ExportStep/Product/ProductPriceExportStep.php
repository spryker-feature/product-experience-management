<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product;

use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductQuery;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat\PriceAmountFormatterInterface;

class ProductPriceExportStep extends AbstractProductExportStep
{
    protected const string PRICE_COLUMN_GROSS_FORMAT = 'Price (%s-%s-%s-Gross)';

    protected const string PRICE_COLUMN_NET_FORMAT = 'Price (%s-%s-%s-Net)';

    public function __construct(
        protected PriceAmountFormatterInterface $priceAmountFormatter,
        protected CurrencyFacadeInterface $currencyFacade,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();
        $priceFormat = $exportStepRequestTransfer->getImportJobConfiguration()[ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY][ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY] ?? null;

        $rows = $this->populateAbstractPrices($rows, $columns, $priceFormat);
        $rows = $this->populateConcretePrices($rows, $columns, $priceFormat);

        return $rows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string> $columns
     *
     * @return array<int, array<string, string>>
     */
    protected function populateAbstractPrices(array $rows, array $columns, ?string $priceFormat): array
    {
        $abstractIdToSkuMap = $this->extractAbstractIdToSkuMap($rows);

        $priceProducts = SpyPriceProductQuery::create()
            ->filterByFkProductAbstract(array_keys($abstractIdToSkuMap), SpyPriceProductQuery::IN)
            ->joinWithPriceType()
            ->joinWithPriceProductStore()
            ->usePriceProductStoreQuery()
                ->joinWithStore()
                ->joinWithCurrency()
            ->endUse()
            ->find();

        $pricesByAbstractSku = [];

        foreach ($priceProducts as $priceProduct) {
            $idProductAbstract = $priceProduct->getFkProductAbstract();

            if (!isset($abstractIdToSkuMap[$idProductAbstract])) {
                continue;
            }

            $abstractSku = $abstractIdToSkuMap[$idProductAbstract];
            $pricesByAbstractSku[$abstractSku][] = $priceProduct;
        }

        foreach ($rows as $index => $row) {
            if (!$this->isAbstractRow($row)) {
                continue;
            }

            $abstractSku = $row[static::COLUMN_ABSTRACT_SKU];

            if (!isset($pricesByAbstractSku[$abstractSku])) {
                continue;
            }

            foreach ($pricesByAbstractSku[$abstractSku] as $priceProduct) {
                $row = $this->populatePriceColumns($row, $columns, $priceProduct, $priceFormat);
            }

            $rows[$index] = $row;
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string> $columns
     *
     * @return array<int, array<string, string>>
     */
    protected function populateConcretePrices(array $rows, array $columns, ?string $priceFormat): array
    {
        $concreteIdToSkuMap = $this->extractConcreteIdToSkuMap($rows);

        $priceProducts = SpyPriceProductQuery::create()
            ->filterByFkProduct(array_keys($concreteIdToSkuMap), SpyPriceProductQuery::IN)
            ->joinWithPriceType()
            ->joinWithPriceProductStore()
            ->usePriceProductStoreQuery()
                ->joinWithStore()
                ->joinWithCurrency()
            ->endUse()
            ->find();

        $pricesByConcreteSku = [];

        foreach ($priceProducts as $priceProduct) {
            $idProduct = $priceProduct->getFkProduct();

            if (!isset($concreteIdToSkuMap[$idProduct])) {
                continue;
            }

            $concreteSku = $concreteIdToSkuMap[$idProduct];
            $pricesByConcreteSku[$concreteSku][] = $priceProduct;
        }

        foreach ($rows as $index => $row) {
            if (!$this->isConcreteRow($row)) {
                continue;
            }

            $concreteSku = $row[static::COLUMN_CONCRETE_SKU];

            if (!isset($pricesByConcreteSku[$concreteSku])) {
                continue;
            }

            foreach ($pricesByConcreteSku[$concreteSku] as $priceProduct) {
                $row = $this->populatePriceColumns($row, $columns, $priceProduct, $priceFormat);
            }

            $rows[$index] = $row;
        }

        return $rows;
    }

    /**
     * @param array<string, string> $row
     * @param array<string> $columns
     *
     * @return array<string, string>
     */
    protected function populatePriceColumns(array $row, array $columns, mixed $priceProduct, ?string $priceFormat): array
    {
        $priceModeName = ucfirst(strtolower($priceProduct->getPriceType()->getName()));

        foreach ($priceProduct->getPriceProductStores() as $priceStore) {
            $storeName = $priceStore->getStore()->getName();
            $currencyCode = $priceStore->getCurrency()->getCode();
            $fractionDigits = $this->currencyFacade->fromIsoCode($currencyCode)->getFractionDigitsOrFail();

            $grossColumn = sprintf(static::PRICE_COLUMN_GROSS_FORMAT, $priceModeName, $storeName, $currencyCode);
            $netColumn = sprintf(static::PRICE_COLUMN_NET_FORMAT, $priceModeName, $storeName, $currencyCode);

            if ($priceStore->getGrossPrice() !== null) {
                $row = $this->setColumn($row, $columns, $grossColumn, $this->priceAmountFormatter->format((int)$priceStore->getGrossPrice(), $priceFormat, $fractionDigits));
            }

            if ($priceStore->getNetPrice() !== null) {
                $row = $this->setColumn($row, $columns, $netColumn, $this->priceAmountFormatter->format((int)$priceStore->getNetPrice(), $priceFormat, $fractionDigits));
            }
        }

        return $row;
    }
}
