<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Orm\Zed\ProductImage\Persistence\SpyProductImage;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSet;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSetToProductImage;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductImageSetReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

abstract class AbstractProductImportImageStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    protected const string IMAGE_SET_NAME = 'default';

    /**
     * @var array<string, int|null>
     */
    protected static array $localeCache = [];

    /**
     * @var array<string, \Orm\Zed\ProductImage\Persistence\SpyProductImageSet>
     */
    protected static array $imageSetsIndexedByOwnerKey = [];

    /**
     * @var array<int, array<int, \Orm\Zed\ProductImage\Persistence\SpyProductImageSetToProductImage>>
     */
    protected static array $imageRelationsIndexedByIdImageSet = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$localeCache = [];
        static::$imageSetsIndexedByOwnerKey = [];
        static::$imageRelationsIndexedByIdImageSet = [];
    }

    public function __construct(
        protected ProductImageSetReaderInterface $productImageSetReader,
        protected ProductRowReaderInterface $productRowReader,
    ) {
    }

    /**
     * @param array<int> $productAbstractIds
     * @param array<int> $productIds
     */
    protected function loadImageSets(array $productAbstractIds, array $productIds): void
    {
        $imageSetsIndexedByOwnerKey = $this->productImageSetReader->getImageSetsIndexedByOwnerKey(static::IMAGE_SET_NAME, $productAbstractIds, $productIds);
        $imageSetIds = array_map(
            static fn (SpyProductImageSet $imageSetEntity): int => $imageSetEntity->getIdProductImageSet(),
            array_values($imageSetsIndexedByOwnerKey),
        );
        static::$imageSetsIndexedByOwnerKey = $imageSetsIndexedByOwnerKey;
        static::$imageRelationsIndexedByIdImageSet = $this->productImageSetReader->getImageRelationsIndexedByIdImageSet($imageSetIds);
    }

    /**
     * @param array<string, array<array{urlSmall: string, urlLarge: string, sortOrder: int}>> $imageGroups
     */
    protected function upsertImageSets(array $imageGroups, ?int $idProductAbstract, ?int $idProduct): void
    {
        foreach ($imageGroups as $localeKey => $imageEntries) {
            $isDefaultLocale = $this->productRowReader->isDefaultImageLocale($localeKey);
            $idLocale = $isDefaultLocale ? null : $this->findLocaleId($localeKey);

            if (!$isDefaultLocale && $idLocale === null) {
                continue;
            }

            $this->upsertImageSet($imageEntries, $idProductAbstract, $idProduct, $idLocale);
        }
    }

    protected function findLocaleId(string $localeKey): ?int
    {
        if (!array_key_exists($localeKey, static::$localeCache)) {
            static::$localeCache[$localeKey] = $this->findLocaleIdByLocaleCode($localeKey);
        }

        return static::$localeCache[$localeKey];
    }

    /**
     * @param array<array{urlSmall: string, urlLarge: string, sortOrder: int}> $imageEntries
     */
    protected function upsertImageSet(array $imageEntries, ?int $idProductAbstract, ?int $idProduct, ?int $idLocale): void
    {
        $ownerKey = $this->productImageSetReader->buildImageSetOwnerKey($idProductAbstract, $idProduct, $idLocale);

        if (!isset(static::$imageSetsIndexedByOwnerKey[$ownerKey]) && !$this->hasImageUrl($imageEntries)) {
            return;
        }

        $imageSetEntity = static::$imageSetsIndexedByOwnerKey[$ownerKey] ?? $this->createImageSet($idProductAbstract, $idProduct, $idLocale);
        static::$imageSetsIndexedByOwnerKey[$ownerKey] = $imageSetEntity;

        foreach ($imageEntries as $entry) {
            $this->saveImageEntry($imageSetEntity->getIdProductImageSet(), $entry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_SORT_ORDER], $entry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_SMALL], $entry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_LARGE]);
        }
    }

    protected function createImageSet(?int $idProductAbstract, ?int $idProduct, ?int $idLocale): SpyProductImageSet
    {
        $imageSetEntity = (new SpyProductImageSet())
            ->setName(static::IMAGE_SET_NAME)
            ->setFkProductAbstract($idProductAbstract)
            ->setFkProduct($idProduct)
            ->setFkLocale($idLocale);
        $imageSetEntity->save();
        static::$imageRelationsIndexedByIdImageSet[$imageSetEntity->getIdProductImageSet()] = [];

        return $imageSetEntity;
    }

    protected function saveImageEntry(int $idProductImageSet, int $sortOrder, string $urlSmall, string $urlLarge): void
    {
        if ($urlSmall === '' && $urlLarge === '') {
            $this->deleteImageBySortOrder($idProductImageSet, $sortOrder);

            return;
        }

        $this->upsertImageInSet($idProductImageSet, $sortOrder, $urlSmall !== '' ? $urlSmall : $urlLarge, $urlLarge !== '' ? $urlLarge : $urlSmall);
    }

    /**
     * @param array<array{urlSmall: string, urlLarge: string, sortOrder: int}> $imageEntries
     */
    protected function hasImageUrl(array $imageEntries): bool
    {
        return array_filter($imageEntries, static fn (array $entry): bool => $entry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_SMALL] !== '' || $entry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_LARGE] !== '') !== [];
    }

    protected function deleteImageBySortOrder(int $idProductImageSet, int $sortOrder): void
    {
        $relationEntity = static::$imageRelationsIndexedByIdImageSet[$idProductImageSet][$sortOrder] ?? null;

        if ($relationEntity === null) {
            return;
        }

        $relationEntity->delete();
        unset(static::$imageRelationsIndexedByIdImageSet[$idProductImageSet][$sortOrder]);

        if (!$this->productImageSetReader->isImageInAnyImageSet($relationEntity->getFkProductImage())) {
            $relationEntity->getSpyProductImage()->delete();
        }
    }

    protected function upsertImageInSet(int $idProductImageSet, int $sortOrder, string $urlSmall, string $urlLarge): void
    {
        $relationEntity = static::$imageRelationsIndexedByIdImageSet[$idProductImageSet][$sortOrder] ?? null;

        if ($relationEntity !== null) {
            $this->updateImageUrls($relationEntity->getSpyProductImage(), $urlSmall, $urlLarge);

            return;
        }

        $this->createImageWithRelation($idProductImageSet, $sortOrder, $urlSmall, $urlLarge);
    }

    protected function updateImageUrls(SpyProductImage $imageEntity, string $urlSmall, string $urlLarge): void
    {
        $imageEntity->setExternalUrlSmall($urlSmall);
        $imageEntity->setExternalUrlLarge($urlLarge);

        if ($imageEntity->isModified()) {
            $imageEntity->save();
        }
    }

    protected function createImageWithRelation(int $idProductImageSet, int $sortOrder, string $urlSmall, string $urlLarge): void
    {
        $imageEntity = new SpyProductImage();
        $imageEntity->setExternalUrlLarge($urlLarge);
        $imageEntity->setExternalUrlSmall($urlSmall);
        $imageEntity->save();

        $relationEntity = new SpyProductImageSetToProductImage();
        $relationEntity->setFkProductImageSet($idProductImageSet);
        $relationEntity->setFkProductImage($imageEntity->getIdProductImage());
        $relationEntity->setSortOrder($sortOrder);
        $relationEntity->save();
        static::$imageRelationsIndexedByIdImageSet[$idProductImageSet][$sortOrder] = $relationEntity;
    }
}
