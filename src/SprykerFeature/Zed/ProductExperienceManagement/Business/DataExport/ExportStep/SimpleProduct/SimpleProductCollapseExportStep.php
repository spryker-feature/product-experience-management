<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\SimpleProduct;

use Generated\Shared\Transfer\ExportStepRequestTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Product\AbstractProductExportStep;

class SimpleProductCollapseExportStep extends AbstractProductExportStep
{
    protected const string COLUMN_PRODUCT_STATUS = 'Product Status';

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, string>>
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();

        $concreteRowsByIdProductAbstract = [];

        foreach ($rows as $row) {
            if ($this->isConcreteRow($row) && isset($row[static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT])) {
                $concreteRowsByIdProductAbstract[$row[static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT]] = $row;
            }
        }

        $collapsedRows = [];

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row)) {
                continue;
            }

            $concreteRow = $concreteRowsByIdProductAbstract[$row[static::INTERNAL_COLUMN_ID_PRODUCT_ABSTRACT] ?? ''] ?? null;

            if ($concreteRow === null) {
                continue;
            }

            $collapsedRows[] = $this->collapseRows($row, $concreteRow, $columns);
        }

        return $collapsedRows;
    }

    /**
     * @param array<string, string> $abstractRow
     * @param array<string, string> $concreteRow
     * @param array<string> $columns
     *
     * @return array<string, string>
     */
    protected function collapseRows(array $abstractRow, array $concreteRow, array $columns): array
    {
        $row = $this->setColumn($abstractRow, $columns, static::COLUMN_PRODUCT_STATUS, $concreteRow[static::COLUMN_PRODUCT_STATUS] ?? '');
        $row = $this->setColumn($row, $columns, static::COLUMN_CONCRETE_SKU, $concreteRow[static::COLUMN_CONCRETE_SKU] ?? '');

        foreach ($columns as $column) {
            if (in_array($column, [static::COLUMN_PRODUCT_STATUS, static::COLUMN_CONCRETE_SKU], true)) {
                continue;
            }

            if (($row[$column] ?? '') === '' && ($concreteRow[$column] ?? '') !== '') {
                $row[$column] = $concreteRow[$column];
            }
        }

        return $row;
    }
}
