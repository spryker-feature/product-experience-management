<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category;

interface CategoryUrlPathBuilderInterface
{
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
    ): array;

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int, int>
     */
    public function getParentNodeIdsIndexedByIdCategoryNode(array $nodeIds): array;

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int, array<int, array<string, string>>>
     */
    public function getNamesIndexedByIdCategoryNodeAndIdLocale(array $nodeIds): array;

    /**
     * @param array<int, string> $localeNamesIndexedByIdLocale
     *
     * @return array<int, string>
     */
    public function getPathsIndexedByIdLocale(?int $idCategoryNode, array $localeNamesIndexedByIdLocale): array;

    /**
     * @param array<int, array<int, array<string, string>>> $namesIndexedByIdNodeAndLocale
     *
     * @return array<int, string>
     */
    public function getLocaleNamesIndexedByIdLocale(array $namesIndexedByIdNodeAndLocale): array;

    /**
     * @uses \Spryker\Zed\Category\Business\Generator\UrlPathGenerator::generate()
     */
    public function buildUrlSegment(string $name): string;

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
    ): array;
}
