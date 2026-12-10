<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\Category;

use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryClosureTableTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use PDO;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;

class CategoryExportDataProvider implements ExportDataProviderInterface
{
    protected const string INTERNAL_COLUMN_ID_CATEGORY = '_id_category';

    protected const string ALIAS_CURSOR = 'export_cursor';

    protected const string ALIAS_ROOT_NODE = 'root_node';

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function getBatch(ExportDataProviderRequestTransfer $exportDataProviderRequestTransfer): array
    {
        $emptyRow = array_fill_keys($exportDataProviderRequestTransfer->getColumns(), '');
        $seedRows = [];

        foreach ($this->findMainNodeRowsAfterCursor($exportDataProviderRequestTransfer->getLimitOrFail(), $exportDataProviderRequestTransfer->getCursorOrFail()) as $mainNodeRow) {
            $row = $emptyRow;
            $row[static::INTERNAL_COLUMN_ID_CATEGORY] = (string)$mainNodeRow[SpyCategoryNodeTableMap::COL_FK_CATEGORY];
            $row[static::INTERNAL_COLUMN_CURSOR_ID] = (string)$mainNodeRow[static::ALIAS_CURSOR];
            $seedRows[] = $row;
        }

        return $seedRows;
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    protected function findMainNodeRowsAfterCursor(int $limit, int $lastId): iterable
    {
        $cursorExpression = '(' . SpyCategoryClosureTableTableMap::COL_DEPTH . ' * 4294967296 + ' . SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE . ')';

        return SpyCategoryNodeQuery::create()
            ->filterByIsMain(true)
            ->useDescendantQuery()
                ->useNodeQuery(static::ALIAS_ROOT_NODE)
                    ->filterByIsRoot(true)
                ->endUse()
            ->endUse()
            ->withColumn($cursorExpression, static::ALIAS_CURSOR)
            ->where($cursorExpression . ' > ?', $lastId, PDO::PARAM_INT)
            ->orderBy(static::ALIAS_CURSOR)
            ->limit($limit)
            ->select([SpyCategoryNodeTableMap::COL_FK_CATEGORY, static::ALIAS_CURSOR])
            ->find();
    }
}
