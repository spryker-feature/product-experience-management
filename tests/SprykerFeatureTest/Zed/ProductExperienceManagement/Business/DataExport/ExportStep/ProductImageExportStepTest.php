<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataExport\ExportStep;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group DataExport
 * @group ExportStep
 * @group ProductImageExportStepTest
 * Add your own group annotations below this line
 */
class ProductImageExportStepTest extends Unit
{
    protected const string COLUMN_IMAGE_SMALL_FIRST = 'Image Small (DEFAULT-1)';

    protected const string COLUMN_IMAGE_SMALL_SECOND = 'Image Small (DEFAULT-2)';

    protected const string IMAGE_SET_NAME_DEFAULT = 'default';

    protected const string IMAGE_SET_NAME_OTHER = 'default1';

    protected const string IMAGE_URL_DEFAULT_SET = 'https://images.example.com/default.jpg';

    protected const string IMAGE_URL_OTHER_SET = 'https://images.example.com/other.jpg';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testExportsOnlyTheImagesOfTheDefaultImageSet(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();
        $this->tester->haveProductAbstractImageSetWithoutLocale($productAbstractTransfer->getIdProductAbstractOrFail(), static::IMAGE_SET_NAME_DEFAULT, [1 => static::IMAGE_URL_DEFAULT_SET]);
        $this->tester->haveProductAbstractImageSetWithoutLocale($productAbstractTransfer->getIdProductAbstractOrFail(), static::IMAGE_SET_NAME_OTHER, [2 => static::IMAGE_URL_OTHER_SET]);

        // Act
        $rows = $this->tester->getBusinessFactory()->createProductImageExportStep()->exportRows($this->createAbstractRowExportStepRequest($productAbstractTransfer));

        // Assert
        $this->assertSame(static::IMAGE_URL_DEFAULT_SET, $rows[0][static::COLUMN_IMAGE_SMALL_FIRST]);
        $this->assertArrayNotHasKey(static::COLUMN_IMAGE_SMALL_SECOND, $rows[0]);
    }

    protected function createAbstractRowExportStepRequest(ProductAbstractTransfer $productAbstractTransfer): ExportStepRequestTransfer
    {
        return (new ExportStepRequestTransfer())
            ->setColumns(['Abstract SKU', 'Concrete SKU', static::COLUMN_IMAGE_SMALL_FIRST, static::COLUMN_IMAGE_SMALL_SECOND])
            ->setRows([[
                'Abstract SKU' => $productAbstractTransfer->getSkuOrFail(),
                'Concrete SKU' => '',
                '_id_product_abstract' => (string)$productAbstractTransfer->getIdProductAbstractOrFail(),
            ]]);
    }
}
