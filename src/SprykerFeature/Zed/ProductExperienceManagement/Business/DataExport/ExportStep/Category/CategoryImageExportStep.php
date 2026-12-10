<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\ExportStep\Category;

use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Orm\Zed\CategoryImage\Persistence\Map\SpyCategoryImageSetTableMap;
use Orm\Zed\CategoryImage\Persistence\Map\SpyCategoryImageSetToCategoryImageTableMap;
use Orm\Zed\CategoryImage\Persistence\Map\SpyCategoryImageTableMap;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageSetQuery;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;

class CategoryImageExportStep implements ExportStepInterface
{
    protected const string INTERNAL_COLUMN_ID_CATEGORY = '_id_category';

    protected const string IMAGE_SET_NAME_DEFAULT = 'default';

    protected const string IMAGE_LOCALE_DEFAULT = 'Default';

    protected const string LOCALE_SEPARATOR = '_';

    protected const string LOCALE_CODE_SEPARATOR = '-';

    protected const string COLUMN_FORMAT_IMAGE_SMALL = 'Image Small (%s-%d)';

    protected const string COLUMN_FORMAT_IMAGE_LARGE = 'Image Large (%s-%d)';

    /**
     * {@inheritDoc}
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();

        $imageValuesIndexedByIdCategory = $this->getImageValuesIndexedByIdCategory($this->extractCategoryIds($rows));

        foreach ($rows as $index => $row) {
            foreach ($imageValuesIndexedByIdCategory[(int)($row[static::INTERNAL_COLUMN_ID_CATEGORY] ?? 0)] ?? [] as $column => $value) {
                if (in_array($column, $columns, true)) {
                    $rows[$index][$column] = $value;
                }
            }
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<int>
     */
    protected function extractCategoryIds(array $rows): array
    {
        $categoryIds = [];

        foreach ($rows as $row) {
            if (isset($row[static::INTERNAL_COLUMN_ID_CATEGORY])) {
                $categoryIds[] = (int)$row[static::INTERNAL_COLUMN_ID_CATEGORY];
            }
        }

        return array_values(array_unique($categoryIds));
    }

    /**
     * @param array<int> $categoryIds
     *
     * @return array<int, array<string, string>>
     */
    protected function getImageValuesIndexedByIdCategory(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $imageQuery = SpyCategoryImageSetQuery::create()
            ->filterByFkCategory_In($categoryIds)
            ->filterByName(static::IMAGE_SET_NAME_DEFAULT)
            ->joinSpyLocale(null, Criteria::LEFT_JOIN);
        $imageQuery
            ->useSpyCategoryImageSetToCategoryImageQuery()
                ->joinSpyCategoryImage()
            ->endUse();
        $imageRows = $imageQuery
            ->orderByIdCategoryImageSet()
            ->orderBy(SpyCategoryImageSetToCategoryImageTableMap::COL_SORT_ORDER)
            ->orderBy(SpyCategoryImageTableMap::COL_ID_CATEGORY_IMAGE)
            ->select([
                SpyCategoryImageSetTableMap::COL_ID_CATEGORY_IMAGE_SET,
                SpyCategoryImageSetTableMap::COL_FK_CATEGORY,
                SpyLocaleTableMap::COL_LOCALE_NAME,
                SpyCategoryImageTableMap::COL_EXTERNAL_URL_SMALL,
                SpyCategoryImageTableMap::COL_EXTERNAL_URL_LARGE,
            ])
            ->find();
        $imageValuesIndexedByIdCategory = [];
        $positionsIndexedByIdImageSet = [];

        foreach ($imageRows as $imageRow) {
            $idCategoryImageSet = (int)$imageRow[SpyCategoryImageSetTableMap::COL_ID_CATEGORY_IMAGE_SET];
            $positionsIndexedByIdImageSet[$idCategoryImageSet] = ($positionsIndexedByIdImageSet[$idCategoryImageSet] ?? 0) + 1;
            $idCategory = (int)$imageRow[SpyCategoryImageSetTableMap::COL_FK_CATEGORY];
            $locale = $imageRow[SpyLocaleTableMap::COL_LOCALE_NAME] === null
                ? static::IMAGE_LOCALE_DEFAULT
                : strtoupper(str_replace(static::LOCALE_SEPARATOR, static::LOCALE_CODE_SEPARATOR, (string)$imageRow[SpyLocaleTableMap::COL_LOCALE_NAME]));
            $imageValuesIndexedByIdCategory[$idCategory][sprintf(static::COLUMN_FORMAT_IMAGE_SMALL, $locale, $positionsIndexedByIdImageSet[$idCategoryImageSet])] = (string)$imageRow[SpyCategoryImageTableMap::COL_EXTERNAL_URL_SMALL];
            $imageValuesIndexedByIdCategory[$idCategory][sprintf(static::COLUMN_FORMAT_IMAGE_LARGE, $locale, $positionsIndexedByIdImageSet[$idCategoryImageSet])] = (string)$imageRow[SpyCategoryImageTableMap::COL_EXTERNAL_URL_LARGE];
        }

        return $imageValuesIndexedByIdCategory;
    }
}
