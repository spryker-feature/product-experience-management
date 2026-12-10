<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\CategoryImage\Persistence\Map\SpyCategoryImageSetToCategoryImageTableMap;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImage;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageQuery;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageSet;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageSetQuery;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageSetToCategoryImage;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageSetToCategoryImageQuery;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use Spryker\Zed\CategoryImage\Dependency\CategoryImageEvents;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;

class CategoryImageStep extends AbstractCategoryImportStep
{
    protected const string IMAGE_SET_NAME_DEFAULT = 'default';

    public function __construct(
        protected CategoryReaderInterface $categoryReader,
        protected CategoryRowReaderInterface $categoryRowReader,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);
        $localeIdsIndexedByLocaleCode = $this->getLocaleIdsIndexedByLocaleCode();
        $categoriesIndexedByKey = $this->categoryReader->getCategoriesIndexedByCategoryKey($this->categoryRowReader->collectCategoryKeys($rows));

        foreach ($rows as $row) {
            $imageCellsIndexedByLocaleCode = $this->expandDefaultImageCellsIndexedByLocaleCode($this->categoryRowReader->extractImageCellsIndexedByLocaleCode($row), $localeIdsIndexedByLocaleCode);
            $lowerCaseKey = $this->categoryRowReader->lowerCaseCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE));
            $idCategory = ($categoriesIndexedByKey[$lowerCaseKey] ?? null)?->getIdCategory();

            if ($imageCellsIndexedByLocaleCode === [] || $idCategory === null) {
                continue;
            }

            $this->saveImageSets($idCategory, $imageCellsIndexedByLocaleCode, $localeIdsIndexedByLocaleCode);
            $response->addPublishEvent((new ImportPublishEventTransfer())->setEventName(CategoryImageEvents::CATEGORY_IMAGE_CATEGORY_PUBLISH)->setEntityId($idCategory));
        }

        return $response;
    }

    /**
     * @param array<string, array<int, array<string, string>>> $imageCellsIndexedByLocaleCode
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     */
    protected function saveImageSets(int $idCategory, array $imageCellsIndexedByLocaleCode, array $localeIdsIndexedByLocaleCode): void
    {
        foreach ($imageCellsIndexedByLocaleCode as $localeCode => $imagesIndexedBySortOrder) {
            $hasImages = $imagesIndexedBySortOrder !== [];
            $imageSetEntity = $this->findOrCreateDefaultImageSet($idCategory, $localeIdsIndexedByLocaleCode[$localeCode], $hasImages);

            if ($imageSetEntity === null) {
                continue;
            }

            $this->deleteImages($imageSetEntity);
            $this->createImages($imageSetEntity, $imagesIndexedBySortOrder);
        }
    }

    /**
     * @param array<string, array<int, array<string, string>>> $imageCellsIndexedByLocaleCode
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     *
     * @return array<string, array<int, array<string, string>>>
     */
    protected function expandDefaultImageCellsIndexedByLocaleCode(array $imageCellsIndexedByLocaleCode, array $localeIdsIndexedByLocaleCode): array
    {
        $defaultImages = $imageCellsIndexedByLocaleCode[CategoryDataSetInterface::IMAGE_LOCALE_DEFAULT] ?? [];
        unset($imageCellsIndexedByLocaleCode[CategoryDataSetInterface::IMAGE_LOCALE_DEFAULT]);
        $imageCellsIndexedByLocaleCode = array_intersect_key($imageCellsIndexedByLocaleCode, $localeIdsIndexedByLocaleCode);

        foreach (array_keys($localeIdsIndexedByLocaleCode) as $localeCode) {
            if ($defaultImages !== [] && ($imageCellsIndexedByLocaleCode[$localeCode] ?? []) === []) {
                $imageCellsIndexedByLocaleCode[$localeCode] = $defaultImages;
            }
        }

        return $imageCellsIndexedByLocaleCode;
    }

    protected function findOrCreateDefaultImageSet(int $idCategory, int $idLocale, bool $hasImages): ?SpyCategoryImageSet
    {
        $imageSetEntity = SpyCategoryImageSetQuery::create()
            ->filterByFkCategory($idCategory)
            ->filterByFkLocale($idLocale)
            ->filterByName(static::IMAGE_SET_NAME_DEFAULT)
            ->findOneOrCreate();

        if ($imageSetEntity->isNew() && !$hasImages) {
            return null;
        }

        if ($imageSetEntity->isNew()) {
            $imageSetEntity->save();
        }

        return $imageSetEntity;
    }

    protected function deleteImages(SpyCategoryImageSet $imageSetEntity): void
    {
        $imageIds = $this->selectIds(
            SpyCategoryImageSetToCategoryImageQuery::create()
                ->filterByFkCategoryImageSet($imageSetEntity->getIdCategoryImageSet())
                ->select([SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE, SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE_SET]),
            SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE,
        );

        if ($imageIds === []) {
            return;
        }

        SpyCategoryImageSetToCategoryImageQuery::create()->filterByFkCategoryImageSet($imageSetEntity->getIdCategoryImageSet())->delete();
        $usedImageIds = $this->selectIds(
            SpyCategoryImageSetToCategoryImageQuery::create()
                ->filterByFkCategoryImage_In($imageIds)
                ->select([SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE, SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE_SET]),
            SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE,
        );
        $orphanImageIds = array_values(array_diff($imageIds, $usedImageIds));

        if ($orphanImageIds !== []) {
            SpyCategoryImageQuery::create()->filterByIdCategoryImage_In($orphanImageIds)->delete();
        }
    }

    /**
     * @param array<int, array<string, string>> $imagesIndexedBySortOrder
     */
    protected function createImages(SpyCategoryImageSet $imageSetEntity, array $imagesIndexedBySortOrder): void
    {
        ksort($imagesIndexedBySortOrder);

        foreach ($imagesIndexedBySortOrder as $sortOrder => $urlsIndexedBySize) {
            $imageEntity = (new SpyCategoryImage())
                ->setExternalUrlSmall($urlsIndexedBySize[CategoryDataSetInterface::IMAGE_SIZE_SMALL] ?? $urlsIndexedBySize[CategoryDataSetInterface::IMAGE_SIZE_LARGE])
                ->setExternalUrlLarge($urlsIndexedBySize[CategoryDataSetInterface::IMAGE_SIZE_LARGE] ?? $urlsIndexedBySize[CategoryDataSetInterface::IMAGE_SIZE_SMALL]);
            $imageEntity->save();
            (new SpyCategoryImageSetToCategoryImage())
                ->setFkCategoryImageSet($imageSetEntity->getIdCategoryImageSet())
                ->setFkCategoryImage($imageEntity->getIdCategoryImage())
                ->setSortOrder($sortOrder)
                ->save();
        }
    }

    /**
     * @return array<int>
     */
    protected function selectIds(ModelCriteria $query, string $idColumn): array
    {
        $ids = [];

        foreach ($query->find() as $row) {
            $ids[(int)$row[$idColumn]] = (int)$row[$idColumn];
        }

        return array_values($ids);
    }
}
