<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\SimpleProduct;

use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractTableMap;
use Orm\Zed\Product\Persistence\Map\SpyProductTableMap;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;

class SimpleProductExportDataProvider implements ExportDataProviderInterface
{
    protected const string COLUMN_ABSTRACT_SKU = 'Abstract SKU';

    protected const string INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT = '_id_product_abstract';

    protected const string ALIAS_SKU = 'AbstractSku';

    protected const string HAVING_SINGLE_CONCRETE = 'COUNT(%s) = 1';

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function getBatch(ExportDataProviderRequestTransfer $exportDataProviderRequestTransfer): array
    {
        $abstractProducts = SpyProductAbstractQuery::create()
            ->joinSpyProduct(null, Criteria::INNER_JOIN)
            ->withColumn(SpyProductAbstractTableMap::COL_ID_PRODUCT_ABSTRACT, static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT)
            ->withColumn(SpyProductAbstractTableMap::COL_SKU, static::ALIAS_SKU)
            ->select([static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT, static::ALIAS_SKU])
            ->filterByIdProductAbstract($exportDataProviderRequestTransfer->getCursorOrFail(), Criteria::GREATER_THAN)
            ->groupByIdProductAbstract()
            ->groupBySku()
            ->having(sprintf(static::HAVING_SINGLE_CONCRETE, SpyProductTableMap::COL_ID_PRODUCT))
            ->orderByIdProductAbstract()
            ->limit($exportDataProviderRequestTransfer->getLimitOrFail())
            ->find()
            ->getData();

        if ($abstractProducts === []) {
            return [];
        }

        $emptyRow = array_fill_keys($exportDataProviderRequestTransfer->getColumns(), '');
        $seedRows = [];

        foreach ($abstractProducts as $abstractProduct) {
            $row = $emptyRow;
            $row[static::COLUMN_ABSTRACT_SKU] = $abstractProduct[static::ALIAS_SKU];
            $row[static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT] = (string)$abstractProduct[static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT];
            $row[static::INTERNAL_COLUMN_CURSOR_ID] = (string)$abstractProduct[static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT];
            $seedRows[] = $row;
        }

        return $seedRows;
    }
}
