<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category;

use Orm\Zed\Category\Persistence\Map\SpyCategoryAttributeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Propel\Runtime\ActiveQuery\Criteria;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class CategoryUrlPathBuilder implements CategoryUrlPathBuilderInterface
{
    protected const string KEY_NAME = 'name';

    protected const string KEY_LOCALE_NAME = 'locale_name';

    protected const string URL_SEPARATOR = '/';

    protected const string URL_WORD_SEPARATOR = '-';

    protected const string NAME_WORD_SEPARATOR = ' ';

    protected const string LOCALE_SEPARATOR = '_';

    protected const int LANGUAGE_CODE_LENGTH = 2;

    public function __construct(
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected CategoryTreeReaderInterface $categoryTreeReader,
    ) {
    }

    /**
     * @param array<int> $subtreeNodeIds
     * @param array<int, int> $parentNodeIdsIndexedByIdCategoryNode
     * @param array<int, array<int, array<string, string>>> $namesIndexedByIdNodeAndLocale
     * @param array<int, string> $basePathsIndexedByIdLocale
     *
     * @return array<int, array<int, string>>
     */
    public function planUrlsIndexedByIdCategoryNodeAndIdLocale(
        array $subtreeNodeIds,
        array $parentNodeIdsIndexedByIdCategoryNode,
        array $namesIndexedByIdNodeAndLocale,
        array $basePathsIndexedByIdLocale
    ): array {
        $pathsIndexedByIdNodeAndLocale = [];
        $urlsIndexedByIdNodeAndLocale = [];

        foreach ($subtreeNodeIds as $idSubtreeNode) {
            foreach ($basePathsIndexedByIdLocale as $idLocale => $basePath) {
                $parentPath = $pathsIndexedByIdNodeAndLocale[$parentNodeIdsIndexedByIdCategoryNode[$idSubtreeNode] ?? 0][$idLocale] ?? $basePath;
                $name = $namesIndexedByIdNodeAndLocale[$idSubtreeNode][$idLocale][static::KEY_NAME] ?? null;
                if ($name === null) {
                    $pathsIndexedByIdNodeAndLocale[$idSubtreeNode][$idLocale] = $parentPath;

                    continue;
                }

                $path = $parentPath . $this->buildUrlSegment($name);
                $pathsIndexedByIdNodeAndLocale[$idSubtreeNode][$idLocale] = $path;
                $urlsIndexedByIdNodeAndLocale[$idSubtreeNode][$idLocale] = $path;
            }
        }

        return $urlsIndexedByIdNodeAndLocale;
    }

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int, int>
     */
    public function getParentNodeIdsIndexedByIdCategoryNode(array $nodeIds): array
    {
        $nodeRows = SpyCategoryNodeQuery::create()
            ->filterByIdCategoryNode_In($nodeIds)
            ->filterByFkParentCategoryNode(null, Criteria::ISNOTNULL)
            ->select([SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE])
            ->find();
        $parentNodeIdsIndexedByIdCategoryNode = [];

        foreach ($nodeRows as $nodeRow) {
            $parentNodeIdsIndexedByIdCategoryNode[(int)$nodeRow[SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE]] = (int)$nodeRow[SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE];
        }

        return $parentNodeIdsIndexedByIdCategoryNode;
    }

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int, array<int, array<string, string>>>
     */
    public function getNamesIndexedByIdCategoryNodeAndIdLocale(array $nodeIds): array
    {
        $nameRows = SpyCategoryNodeQuery::create()
            ->filterByIdCategoryNode_In($nodeIds)
            ->useCategoryQuery()
                ->useAttributeQuery()
                    ->joinLocale()
                ->endUse()
            ->endUse()
            ->select([SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_IS_ROOT, SpyCategoryAttributeTableMap::COL_FK_LOCALE, SpyCategoryAttributeTableMap::COL_NAME, SpyLocaleTableMap::COL_LOCALE_NAME])
            ->find();
        $namesIndexedByIdNodeAndLocale = [];

        foreach ($nameRows as $nameRow) {
            $namesIndexedByIdNodeAndLocale[(int)$nameRow[SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE]][(int)$nameRow[SpyCategoryAttributeTableMap::COL_FK_LOCALE]] = [
                static::KEY_NAME => $nameRow[SpyCategoryNodeTableMap::COL_IS_ROOT] ? '' : (string)$nameRow[SpyCategoryAttributeTableMap::COL_NAME],
                static::KEY_LOCALE_NAME => (string)$nameRow[SpyLocaleTableMap::COL_LOCALE_NAME],
            ];
        }

        return $namesIndexedByIdNodeAndLocale;
    }

    /**
     * @param array<int, string> $localeNamesIndexedByIdLocale
     *
     * @return array<int, string>
     */
    public function getPathsIndexedByIdLocale(?int $idCategoryNode, array $localeNamesIndexedByIdLocale): array
    {
        $nodeIds = $idCategoryNode === null ? [] : array_keys($this->categoryTreeReader->getAncestorDepthsIndexedByIdCategoryNode($idCategoryNode));
        $namesIndexedByIdNodeAndLocale = $nodeIds === [] ? [] : $this->getNamesIndexedByIdCategoryNodeAndIdLocale($nodeIds);
        $pathsIndexedByIdLocale = [];

        foreach ($localeNamesIndexedByIdLocale + $this->getLocaleNamesIndexedByIdLocale($namesIndexedByIdNodeAndLocale) as $idLocale => $localeName) {
            $pathsIndexedByIdLocale[$idLocale] = static::URL_SEPARATOR . $this->buildUrlPrefix($localeName);

            foreach (array_reverse($nodeIds) as $idNode) {
                $pathsIndexedByIdLocale[$idLocale] .= $this->buildUrlSegment($namesIndexedByIdNodeAndLocale[$idNode][$idLocale][static::KEY_NAME] ?? '');
            }
        }

        return $pathsIndexedByIdLocale;
    }

    /**
     * @param array<int, array<int, array<string, string>>> $namesIndexedByIdNodeAndLocale
     *
     * @return array<int, string>
     */
    public function getLocaleNamesIndexedByIdLocale(array $namesIndexedByIdNodeAndLocale): array
    {
        $localeNamesIndexedByIdLocale = [];

        foreach ($namesIndexedByIdNodeAndLocale as $namesIndexedByIdLocale) {
            foreach ($namesIndexedByIdLocale as $idLocale => $name) {
                $localeNamesIndexedByIdLocale[$idLocale] = $name[static::KEY_LOCALE_NAME];
            }
        }

        return $localeNamesIndexedByIdLocale;
    }

    /**
     * @uses \Spryker\Zed\Category\Communication\Updater\CategoryUrlUpdater::getUrlLocalizedPrefix()
     */
    protected function buildUrlPrefix(string $localeName): string
    {
        if ($this->productExperienceManagementConfig->isFullLocaleNamesInCategoryUrlEnabled()) {
            return str_replace(static::LOCALE_SEPARATOR, static::URL_WORD_SEPARATOR, strtolower($localeName));
        }

        return mb_substr($localeName, 0, static::LANGUAGE_CODE_LENGTH);
    }

    /**
     * @uses \Spryker\Zed\Category\Business\Generator\UrlPathGenerator::generate()
     */
    public function buildUrlSegment(string $name): string
    {
        $name = trim($name);

        return $name === '' ? '' : static::URL_SEPARATOR . mb_strtolower(str_replace(static::NAME_WORD_SEPARATOR, static::URL_WORD_SEPARATOR, $name));
    }

    /**
     * @param array<int, array<int, array<string, string>>> $namesIndexedByIdNodeAndLocale
     * @param array<int, string> $namesIndexedByIdLocale
     * @param array<int, string> $localeNamesIndexedByIdLocale
     *
     * @return array<int, array<int, array<string, string>>>
     */
    public function expandNamesWithNodeNames(
        array $namesIndexedByIdNodeAndLocale,
        int $idCategoryNode,
        array $namesIndexedByIdLocale,
        array $localeNamesIndexedByIdLocale
    ): array {
        foreach ($namesIndexedByIdLocale as $idLocale => $name) {
            $namesIndexedByIdNodeAndLocale[$idCategoryNode][$idLocale] = [static::KEY_NAME => $name, static::KEY_LOCALE_NAME => $localeNamesIndexedByIdLocale[$idLocale]];
        }

        return $namesIndexedByIdNodeAndLocale;
    }
}
