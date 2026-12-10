<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataExport;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\DataProvider\SimpleProduct\SimpleProductExportDataProvider;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Export
 * @group SimpleProductExportDataProviderTest
 */
class SimpleProductExportDataProviderTest extends Unit
{
    protected const array COLUMNS = ['Abstract SKU', 'Concrete SKU', 'Approval Status'];

    protected const string COLUMN_ABSTRACT_SKU = 'Abstract SKU';

    protected const int LIMIT = 1000;

    protected ProductExperienceManagementBusinessTester $tester;

    public function testReturnsOnlyAbstractProductsWithExactlyOneConcrete(): void
    {
        // Arrange
        $simpleProductTransfer = $this->tester->haveProduct();
        $productWithTwoConcretesTransfer = $this->tester->haveProduct();
        $this->tester->haveProductConcrete([
            ProductConcreteTransfer::FK_PRODUCT_ABSTRACT => $productWithTwoConcretesTransfer->getFkProductAbstractOrFail(),
            ProductConcreteTransfer::ABSTRACT_SKU => $productWithTwoConcretesTransfer->getAbstractSkuOrFail(),
        ]);
        $abstractWithoutConcreteTransfer = $this->tester->haveProductAbstract();
        $cursor = min(
            $simpleProductTransfer->getFkProductAbstractOrFail(),
            $productWithTwoConcretesTransfer->getFkProductAbstractOrFail(),
            $abstractWithoutConcreteTransfer->getIdProductAbstractOrFail(),
        ) - 1;

        // Act
        $rows = (new SimpleProductExportDataProvider())->getBatch($this->createRequest(static::LIMIT, $cursor));

        // Assert
        $skus = array_column($rows, static::COLUMN_ABSTRACT_SKU);
        $this->assertContains($simpleProductTransfer->getAbstractSkuOrFail(), $skus);
        $this->assertNotContains($productWithTwoConcretesTransfer->getAbstractSkuOrFail(), $skus);
        $this->assertNotContains($abstractWithoutConcreteTransfer->getSkuOrFail(), $skus);
    }

    public function testSeedsEveryRowWithTheRequestedColumnsAndTheCursor(): void
    {
        // Arrange
        $simpleProductTransfer = $this->tester->haveProduct();
        $cursor = $simpleProductTransfer->getFkProductAbstractOrFail() - 1;

        // Act
        $rows = (new SimpleProductExportDataProvider())->getBatch($this->createRequest(1, $cursor));

        // Assert
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame($simpleProductTransfer->getAbstractSkuOrFail(), $row[static::COLUMN_ABSTRACT_SKU]);
        $this->assertSame('', $row['Concrete SKU']);
        $this->assertSame('', $row['Approval Status']);
        $this->assertSame((string)$simpleProductTransfer->getFkProductAbstractOrFail(), $row[ExportDataProviderInterface::INTERNAL_COLUMN_CURSOR_ID]);
        $this->assertSame((string)$simpleProductTransfer->getFkProductAbstractOrFail(), $row['_id_product_abstract']);
    }

    public function testReturnsRowsAfterTheCursorInAscendingOrderAndAnEmptyBatchAtTheEnd(): void
    {
        // Arrange
        $firstProductTransfer = $this->tester->haveProduct();
        $secondProductTransfer = $this->tester->haveProduct();
        $dataProvider = new SimpleProductExportDataProvider();

        // Act
        $rows = $dataProvider->getBatch($this->createRequest(static::LIMIT, $firstProductTransfer->getFkProductAbstractOrFail()));
        $emptyBatch = $dataProvider->getBatch($this->createRequest(static::LIMIT, $secondProductTransfer->getFkProductAbstractOrFail()));

        // Assert
        $cursors = array_map('intval', array_column($rows, ExportDataProviderInterface::INTERNAL_COLUMN_CURSOR_ID));
        $this->assertSame($secondProductTransfer->getFkProductAbstractOrFail(), $cursors[0]);
        $sortedCursors = $cursors;
        sort($sortedCursors);
        $this->assertSame($sortedCursors, $cursors);
        $this->assertSame([], $emptyBatch);
    }

    protected function createRequest(int $limit, int $cursor): ExportDataProviderRequestTransfer
    {
        return (new ExportDataProviderRequestTransfer())
            ->setColumns(static::COLUMNS)
            ->setLimit($limit)
            ->setCursor($cursor);
    }
}
