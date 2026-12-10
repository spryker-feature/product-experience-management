<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product;

interface ProductImageSetReaderInterface
{
    /**
     * @param array<int> $productAbstractIds
     * @param array<int> $productIds
     *
     * @return array<string, \Orm\Zed\ProductImage\Persistence\SpyProductImageSet>
     */
    public function getImageSetsIndexedByOwnerKey(string $imageSetName, array $productAbstractIds, array $productIds): array;

    /**
     * @param array<int> $imageSetIds
     *
     * @return array<int, array<int, \Orm\Zed\ProductImage\Persistence\SpyProductImageSetToProductImage>>
     */
    public function getImageRelationsIndexedByIdImageSet(array $imageSetIds): array;

    public function buildImageSetOwnerKey(?int $idProductAbstract, ?int $idProduct, ?int $idLocale): string;

    public function isImageInAnyImageSet(int $idProductImage): bool;
}
