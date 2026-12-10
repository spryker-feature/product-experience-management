<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product;

use Orm\Zed\ProductImage\Persistence\SpyProductImageSetQuery;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSetToProductImageQuery;

class ProductImageSetReader implements ProductImageSetReaderInterface
{
    /**
     * @param array<int> $productAbstractIds
     * @param array<int> $productIds
     *
     * @return array<string, \Orm\Zed\ProductImage\Persistence\SpyProductImageSet>
     */
    public function getImageSetsIndexedByOwnerKey(string $imageSetName, array $productAbstractIds, array $productIds): array
    {
        if ($productAbstractIds === [] && $productIds === []) {
            return [];
        }

        $imageSetQuery = SpyProductImageSetQuery::create()->filterByName($imageSetName);
        $imageSetQuery = $productAbstractIds !== []
            ? $imageSetQuery->filterByFkProductAbstract_In($productAbstractIds)
            : $imageSetQuery->filterByFkProduct_In($productIds);
        $imageSetsIndexedByOwnerKey = [];

        foreach ($imageSetQuery->find() as $imageSetEntity) {
            $ownerKey = $this->buildImageSetOwnerKey($imageSetEntity->getFkProductAbstract(), $imageSetEntity->getFkProduct(), $imageSetEntity->getFkLocale());
            $imageSetsIndexedByOwnerKey[$ownerKey] = $imageSetEntity;
        }

        return $imageSetsIndexedByOwnerKey;
    }

    /**
     * @param array<int> $imageSetIds
     *
     * @return array<int, array<int, \Orm\Zed\ProductImage\Persistence\SpyProductImageSetToProductImage>>
     */
    public function getImageRelationsIndexedByIdImageSet(array $imageSetIds): array
    {
        $imageRelationsIndexedByIdImageSet = array_fill_keys($imageSetIds, []);

        if ($imageSetIds === []) {
            return $imageRelationsIndexedByIdImageSet;
        }

        $relationEntities = SpyProductImageSetToProductImageQuery::create()
            ->filterByFkProductImageSet_In($imageSetIds)
            ->joinWithSpyProductImage()
            ->find();

        foreach ($relationEntities as $relationEntity) {
            $imageRelationsIndexedByIdImageSet[$relationEntity->getFkProductImageSet()][(int)$relationEntity->getSortOrder()] = $relationEntity;
        }

        return $imageRelationsIndexedByIdImageSet;
    }

    public function buildImageSetOwnerKey(?int $idProductAbstract, ?int $idProduct, ?int $idLocale): string
    {
        return sprintf('%d:%d:%d', $idProductAbstract, $idProduct, $idLocale);
    }

    public function isImageInAnyImageSet(int $idProductImage): bool
    {
        return SpyProductImageSetToProductImageQuery::create()->filterByFkProductImage($idProductImage)->exists();
    }
}
