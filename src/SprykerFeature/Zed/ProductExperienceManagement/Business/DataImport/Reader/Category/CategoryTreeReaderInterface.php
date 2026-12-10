<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

interface CategoryTreeReaderInterface
{
    /**
     * @param array<int> $categoryNodeIds
     *
     * @return array<int, array<string>>
     */
    public function getAscendantCategoryKeysGroupedByIdCategoryNode(array $categoryNodeIds): array;

    /**
     * @param array<int> $parentCategoryNodeIds
     *
     * @return array<int, array<int, array<string>>>
     */
    public function getSiblingNamesGroupedByIdParentCategoryNode(array $parentCategoryNodeIds): array;

    public function findRootCategoryKey(): ?string;

    /**
     * @return array<int, int>
     */
    public function getSubtreeDepthsIndexedByIdCategoryNode(int $idCategoryNode): array;

    /**
     * @return array<int, int>
     */
    public function getAncestorDepthsIndexedByIdCategoryNode(int $idCategoryNode): array;

    /**
     * @return array<int>
     */
    public function getExtraCategoryNodeIds(int $idCategory): array;

    /**
     * @return array<int>
     */
    public function getCategoryIdsOfCategoryNodeAndChildren(int $idCategoryNode): array;

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int>
     */
    public function getAscendantCategoryNodeIds(array $nodeIds): array;

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int>
     */
    public function getProductAbstractIdsByCategoryNodeIds(array $nodeIds): array;
}
