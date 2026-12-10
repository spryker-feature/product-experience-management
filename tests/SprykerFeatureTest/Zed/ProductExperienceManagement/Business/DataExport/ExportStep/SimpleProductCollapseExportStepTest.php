<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataExport\ExportStep;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\SimpleProduct\SimpleProductCollapseExportStep;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ExportStep
 * @group SimpleProductCollapseExportStepTest
 */
class SimpleProductCollapseExportStepTest extends Unit
{
    protected const array COLUMNS = ['Abstract SKU', 'Concrete SKU', 'Approval Status', 'Product Status', 'Stores', 'Name (en_US)', 'Stock (Warehouse1)', 'Price (Default-DE-EUR-Gross)'];

    public function testCollapsesTheAbstractRowAndItsConcreteRowIntoOneRow(): void
    {
        // Arrange
        $rows = [
            $this->buildRow(['Abstract SKU' => 'simple-001', 'Approval Status' => 'approved', 'Stores' => 'DE;AT', 'Name (en_US)' => 'Bottle', 'Price (Default-DE-EUR-Gross)' => '2490', '_id_product_abstract' => '7']),
            $this->buildRow(['Abstract SKU' => 'simple-001', 'Concrete SKU' => 'simple-001-c', 'Product Status' => 'active', 'Name (en_US)' => 'Bottle concrete', 'Stock (Warehouse1)' => '120', 'Price (Default-DE-EUR-Gross)' => '2490', '_id_product_abstract' => '7', '_id_product' => '70']),
        ];

        // Act
        $collapsedRows = (new SimpleProductCollapseExportStep())->exportRows((new ExportStepRequestTransfer())->setRows($rows)->setColumns(static::COLUMNS));

        // Assert
        $this->assertCount(1, $collapsedRows);
        $row = $collapsedRows[0];
        $this->assertSame('simple-001', $row['Abstract SKU']);
        $this->assertSame('simple-001-c', $row['Concrete SKU']);
        $this->assertSame('approved', $row['Approval Status']);
        $this->assertSame('active', $row['Product Status']);
        $this->assertSame('DE;AT', $row['Stores'], 'abstract-only column kept');
        $this->assertSame('120', $row['Stock (Warehouse1)'], 'concrete-only column taken from the concrete row');
        $this->assertSame('Bottle', $row['Name (en_US)'], 'the abstract value wins when both rows have one');
        $this->assertSame('7', $row['_id_product_abstract']);
    }

    public function testDropsAbstractRowsWithoutAConcreteRowAndConcreteRowsWithoutAnAbstractRowAndKeepsTheOrder(): void
    {
        // Arrange
        $rows = [
            $this->buildRow(['Abstract SKU' => 'lonely-abstract', 'Approval Status' => 'approved', '_id_product_abstract' => '1']),
            $this->buildRow(['Abstract SKU' => 'second', 'Approval Status' => 'draft', '_id_product_abstract' => '2']),
            $this->buildRow(['Abstract SKU' => 'first', 'Approval Status' => 'approved', '_id_product_abstract' => '3']),
            $this->buildRow(['Abstract SKU' => 'orphan', 'Concrete SKU' => 'orphan-c', 'Product Status' => 'active', '_id_product_abstract' => '9', '_id_product' => '90']),
            $this->buildRow(['Abstract SKU' => 'first', 'Concrete SKU' => 'first-c', 'Product Status' => 'Inactive', '_id_product_abstract' => '3', '_id_product' => '30']),
            $this->buildRow(['Abstract SKU' => 'second', 'Concrete SKU' => 'second-c', 'Product Status' => 'active', '_id_product_abstract' => '2', '_id_product' => '20']),
        ];

        // Act
        $collapsedRows = (new SimpleProductCollapseExportStep())->exportRows((new ExportStepRequestTransfer())->setRows($rows)->setColumns(static::COLUMNS));

        // Assert
        $this->assertSame(['second', 'first'], array_column($collapsedRows, 'Abstract SKU'));
        $this->assertSame(['second-c', 'first-c'], array_column($collapsedRows, 'Concrete SKU'));
        $this->assertSame(['draft', 'approved'], array_column($collapsedRows, 'Approval Status'));
        $this->assertSame(['active', 'Inactive'], array_column($collapsedRows, 'Product Status'));
    }

    public function testWritesOnlyRequestedColumns(): void
    {
        // Arrange
        $columns = ['Abstract SKU', 'Product Status'];
        $rows = [
            $this->buildRow(['Abstract SKU' => 'a', '_id_product_abstract' => '1'], $columns),
            $this->buildRow(['Abstract SKU' => 'a', 'Concrete SKU' => 'a-c', 'Product Status' => 'active', '_id_product_abstract' => '1', '_id_product' => '10'], $columns),
        ];

        // Act
        $collapsedRows = (new SimpleProductCollapseExportStep())->exportRows((new ExportStepRequestTransfer())->setRows($rows)->setColumns($columns));

        // Assert
        $this->assertArrayNotHasKey('Approval Status', $collapsedRows[0]);
        $this->assertSame('active', $collapsedRows[0]['Product Status']);
    }

    /**
     * @param array<string, string> $values
     * @param array<string> $columns
     *
     * @return array<string, string>
     */
    protected function buildRow(array $values, array $columns = self::COLUMNS): array
    {
        return array_merge(array_fill_keys($columns, ''), $values);
    }
}
