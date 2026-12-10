<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepErrorTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Orm\Zed\Locale\Persistence\SpyLocaleQuery;
use Orm\Zed\Url\Persistence\Map\SpyUrlTableMap;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryUrlPathBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;

class CategoryUrlValidator implements CategoryUrlValidatorInterface
{
    protected const string KEY_ID_PARENT_NODE = 'id_parent_node';

    protected const string KEY_IS_MAIN = 'is_main';

    protected const string KEY_IS_ROOT = 'is_root';

    protected const string KEY_PREFIX_NEW_NODE = 'new-';

    public function __construct(
        protected CategoryUrlPathBuilderInterface $categoryUrlPathBuilder,
        protected CategoryTreeReaderInterface $categoryTreeReader,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function validateUrls(
        int $rowNumber,
        string $categoryKey,
        ?int $idCategory,
        array $namesIndexedByIdLocale,
        ?int $idParentCategoryNode,
        ?array $extraParentNodeIds,
    ): ImportRowValidationCollectionTransfer {
        $importRowValidationCollectionTransfer = (new ImportRowValidationCollectionTransfer())->setIsSuccessful(true);
        $usedUrl = $this->findUsedUrl($idCategory, $namesIndexedByIdLocale, $idParentCategoryNode, $extraParentNodeIds);

        if ($usedUrl === null) {
            return $importRowValidationCollectionTransfer;
        }

        return $importRowValidationCollectionTransfer
            ->setIsSuccessful(false)
            ->addError((new ImportStepErrorTransfer())
                ->setCsvRowNumber($rowNumber)
                ->setErrorMessage(sprintf('The category \'%s\' cannot be saved because its URL \'%s\' is already used by another page. Expected: a name that gives a free URL on this level. Please update the value.', $categoryKey, $usedUrl)));
    }

    /**
     * @param array<int, string> $namesIndexedByIdLocale
     * @param array<int>|null $extraParentNodeIds
     */
    protected function findUsedUrl(?int $idCategory, array $namesIndexedByIdLocale, ?int $idParentCategoryNode, ?array $extraParentNodeIds): ?string
    {
        $localeNamesIndexedByIdLocale = $this->readLocaleNamesIndexedByIdLocale(array_keys($namesIndexedByIdLocale));
        $nodeRowsIndexedByIdCategoryNode = $idCategory === null ? [] : $this->getNodeRowsIndexedByIdCategoryNode($idCategory);
        $parentNodeIdsOfNewNodes = $nodeRowsIndexedByIdCategoryNode === [] ? [$idParentCategoryNode, ...($extraParentNodeIds ?? [])] : ($extraParentNodeIds ?? []);
        $plannedUrlsIndexedByIdNode = $this->planExistingNodeUrlsIndexedByIdCategoryNodeAndIdLocale($nodeRowsIndexedByIdCategoryNode, $namesIndexedByIdLocale, $localeNamesIndexedByIdLocale, $idParentCategoryNode, $extraParentNodeIds, $parentNodeIdsOfNewNodes);

        foreach ($parentNodeIdsOfNewNodes as $index => $idNewParentNode) {
            $plannedUrlsIndexedByIdNode[static::KEY_PREFIX_NEW_NODE . $index] = $this->planNewNodeUrlsIndexedByIdLocale($idNewParentNode, $namesIndexedByIdLocale, $localeNamesIndexedByIdLocale);
        }

        return $this->findUrlUsedByAnotherPage($plannedUrlsIndexedByIdNode);
    }

    /**
     * @param array<int, array<string, mixed>> $nodeRowsIndexedByIdCategoryNode
     * @param array<int, string> $namesIndexedByIdLocale
     * @param array<int, string> $localeNamesIndexedByIdLocale
     * @param array<int>|null $extraParentNodeIds
     * @param array<int|null> $parentNodeIdsOfNewNodes
     *
     * @return array<int, array<int, string>>
     */
    protected function planExistingNodeUrlsIndexedByIdCategoryNodeAndIdLocale(
        array $nodeRowsIndexedByIdCategoryNode,
        array $namesIndexedByIdLocale,
        array $localeNamesIndexedByIdLocale,
        ?int $idParentCategoryNode,
        ?array $extraParentNodeIds,
        array &$parentNodeIdsOfNewNodes,
    ): array {
        $plannedUrlsIndexedByIdNode = [];

        foreach ($nodeRowsIndexedByIdCategoryNode as $idCategoryNode => $nodeRow) {
            $idCurrentParentNode = $nodeRow[static::KEY_ID_PARENT_NODE];

            if (!$nodeRow[static::KEY_IS_MAIN] && $extraParentNodeIds !== null && !in_array($idCurrentParentNode, $extraParentNodeIds, true)) {
                continue;
            }

            $parentNodeIdsOfNewNodes = array_diff($parentNodeIdsOfNewNodes, [$idCurrentParentNode]);
            $idNewParentNode = $nodeRow[static::KEY_IS_MAIN] ? $idParentCategoryNode ?? $idCurrentParentNode : $idCurrentParentNode;
            $plannedUrlsIndexedByIdNode += $this->planExistingSubtreeUrlsIndexedByIdCategoryNodeAndIdLocale($idCategoryNode, $idNewParentNode, $nodeRow[static::KEY_IS_ROOT] ? [] : $namesIndexedByIdLocale, $localeNamesIndexedByIdLocale);
        }

        return $plannedUrlsIndexedByIdNode;
    }

    /**
     * @param array<int|string, array<int, string>> $plannedUrlsIndexedByIdNode
     */
    protected function findUrlUsedByAnotherPage(array $plannedUrlsIndexedByIdNode): ?string
    {
        $plannedUrls = array_merge(...array_values(array_map(array_values(...), $plannedUrlsIndexedByIdNode)));

        if ($plannedUrls === []) {
            return null;
        }

        $urlRows = SpyUrlQuery::create()
            ->filterByUrl_In($plannedUrls)
            ->filterByFkResourceRedirect(null, Criteria::ISNULL)
            ->select([SpyUrlTableMap::COL_URL, SpyUrlTableMap::COL_FK_RESOURCE_CATEGORYNODE])
            ->find();

        foreach ($urlRows as $urlRow) {
            $idCategoryNode = $urlRow[SpyUrlTableMap::COL_FK_RESOURCE_CATEGORYNODE];

            if ($idCategoryNode === null || !isset($plannedUrlsIndexedByIdNode[(int)$idCategoryNode])) {
                return (string)$urlRow[SpyUrlTableMap::COL_URL];
            }
        }

        return null;
    }

    /**
     * @param array<int, string> $namesIndexedByIdLocale
     * @param array<int, string> $localeNamesIndexedByIdLocale
     *
     * @return array<int, array<int, string>>
     */
    protected function planExistingSubtreeUrlsIndexedByIdCategoryNodeAndIdLocale(
        int $idCategoryNode,
        ?int $idParentCategoryNode,
        array $namesIndexedByIdLocale,
        array $localeNamesIndexedByIdLocale
    ): array {
        $subtreeNodeIds = array_keys($this->categoryTreeReader->getSubtreeDepthsIndexedByIdCategoryNode($idCategoryNode));
        $namesIndexedByIdNodeAndLocale = $this->categoryUrlPathBuilder->getNamesIndexedByIdCategoryNodeAndIdLocale($subtreeNodeIds);

        $namesIndexedByIdNodeAndLocale = $this->categoryUrlPathBuilder->expandNamesWithNodeNames($namesIndexedByIdNodeAndLocale, $idCategoryNode, $namesIndexedByIdLocale, $localeNamesIndexedByIdLocale);

        return $this->categoryUrlPathBuilder->planUrlsIndexedByIdCategoryNodeAndIdLocale(
            $subtreeNodeIds,
            $this->categoryUrlPathBuilder->getParentNodeIdsIndexedByIdCategoryNode($subtreeNodeIds),
            $namesIndexedByIdNodeAndLocale,
            $this->categoryUrlPathBuilder->getPathsIndexedByIdLocale($idParentCategoryNode, $this->categoryUrlPathBuilder->getLocaleNamesIndexedByIdLocale($namesIndexedByIdNodeAndLocale)),
        );
    }

    /**
     * @param array<int, string> $namesIndexedByIdLocale
     * @param array<int, string> $localeNamesIndexedByIdLocale
     *
     * @return array<int, string>
     */
    protected function planNewNodeUrlsIndexedByIdLocale(?int $idParentCategoryNode, array $namesIndexedByIdLocale, array $localeNamesIndexedByIdLocale): array
    {
        $pathsIndexedByIdLocale = $this->categoryUrlPathBuilder->getPathsIndexedByIdLocale($idParentCategoryNode, $localeNamesIndexedByIdLocale);
        $urlsIndexedByIdLocale = [];

        foreach ($namesIndexedByIdLocale as $idLocale => $name) {
            $urlsIndexedByIdLocale[$idLocale] = $pathsIndexedByIdLocale[$idLocale] . ($idParentCategoryNode === null ? '' : $this->categoryUrlPathBuilder->buildUrlSegment($name));
        }

        return $urlsIndexedByIdLocale;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getNodeRowsIndexedByIdCategoryNode(int $idCategory): array
    {
        $nodeRows = SpyCategoryNodeQuery::create()
            ->filterByFkCategory($idCategory)
            ->select([SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_IS_MAIN, SpyCategoryNodeTableMap::COL_IS_ROOT])
            ->find();
        $nodeRowsIndexedByIdNode = [];

        foreach ($nodeRows as $nodeRow) {
            $idParentNode = $nodeRow[SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE];
            $nodeRowsIndexedByIdNode[(int)$nodeRow[SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE]] = [
                static::KEY_ID_PARENT_NODE => $idParentNode === null ? null : (int)$idParentNode,
                static::KEY_IS_MAIN => (bool)$nodeRow[SpyCategoryNodeTableMap::COL_IS_MAIN],
                static::KEY_IS_ROOT => (bool)$nodeRow[SpyCategoryNodeTableMap::COL_IS_ROOT],
            ];
        }

        return $nodeRowsIndexedByIdNode;
    }

    /**
     * @param array<int> $localeIds
     *
     * @return array<int, string>
     */
    protected function readLocaleNamesIndexedByIdLocale(array $localeIds): array
    {
        if ($localeIds === []) {
            return [];
        }

        $localeRows = SpyLocaleQuery::create()
            ->filterByIdLocale_In($localeIds)
            ->select([SpyLocaleTableMap::COL_ID_LOCALE, SpyLocaleTableMap::COL_LOCALE_NAME])
            ->find();
        $localeNamesIndexedByIdLocale = [];

        foreach ($localeRows as $localeRow) {
            $localeNamesIndexedByIdLocale[(int)$localeRow[SpyLocaleTableMap::COL_ID_LOCALE]] = (string)$localeRow[SpyLocaleTableMap::COL_LOCALE_NAME];
        }

        return $localeNamesIndexedByIdLocale;
    }
}
