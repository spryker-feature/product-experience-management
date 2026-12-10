<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataExport;

use Codeception\Test\Unit;
use Orm\Zed\ProductImage\Persistence\SpyProductImage;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSet;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSetToProductImage;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group Export
 * @group ProductExportPlaceholderProviderTest
 * Add your own group annotations below this line
 */
class ProductExportPlaceholderProviderTest extends Unit
{
    protected const string PLACEHOLDER_SORT_ORDER = 'sort_order';

    protected const int SORT_ORDER_FAR_AWAY = 100000;

    protected const string IMAGE_SET_NAME_OTHER = 'default1';

    protected const string IMAGE_URL = 'https://images.example.com/other.jpg';

    protected ProductExperienceManagementBusinessTester $tester;

    public function testListsTheImageSortOrdersInUseInsteadOfEveryNumberUpToTheHighest(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();
        $productImageSetEntity = (new SpyProductImageSet())
            ->setName('default')
            ->setFkProductAbstract($productAbstractTransfer->getIdProductAbstractOrFail());
        $productImageSetEntity->save();
        $this->haveProductImageInSet($productImageSetEntity, 0);
        $this->haveProductImageInSet($productImageSetEntity, static::SORT_ORDER_FAR_AWAY);

        // Act
        $sortOrders = $this->tester->getBusinessFactory()->createExportPlaceholderProvider()->getPlaceholderValues()[static::PLACEHOLDER_SORT_ORDER];

        // Assert
        $this->assertContains('0', $sortOrders);
        $this->assertContains((string)static::SORT_ORDER_FAR_AWAY, $sortOrders);
        $this->assertNotContains((string)(static::SORT_ORDER_FAR_AWAY - 1), $sortOrders);
        $this->assertSame(array_values(array_unique($sortOrders)), $sortOrders);
    }

    public function testDoesNotListTheSortOrdersOfImageSetsWithAnotherName(): void
    {
        // Arrange
        $productAbstractTransfer = $this->tester->haveProductAbstract();
        $this->tester->haveProductAbstractImageSetWithoutLocale($productAbstractTransfer->getIdProductAbstractOrFail(), static::IMAGE_SET_NAME_OTHER, [static::SORT_ORDER_FAR_AWAY + 1 => static::IMAGE_URL]);

        // Act
        $sortOrders = $this->tester->getBusinessFactory()->createExportPlaceholderProvider()->getPlaceholderValues()[static::PLACEHOLDER_SORT_ORDER];

        // Assert
        $this->assertNotContains((string)(static::SORT_ORDER_FAR_AWAY + 1), $sortOrders);
    }

    protected function haveProductImageInSet(SpyProductImageSet $productImageSetEntity, int $sortOrder): void
    {
        $productImageEntity = (new SpyProductImage())
            ->setExternalUrlSmall('https://images.example.com/small.jpg')
            ->setExternalUrlLarge('https://images.example.com/large.jpg');
        $productImageEntity->save();

        (new SpyProductImageSetToProductImage())
            ->setFkProductImageSet($productImageSetEntity->getIdProductImageSet())
            ->setFkProductImage($productImageEntity->getIdProductImage())
            ->setSortOrder($sortOrder)
            ->save();
    }
}
