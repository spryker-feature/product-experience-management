<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category;

interface CategoryReaderInterface
{
    /**
     * @uses \Spryker\Zed\Category\CategoryConfig::CATEGORY_TEMPLATE_DEFAULT
     */
    public const string CATEGORY_TEMPLATE_DEFAULT = 'Catalog (default)';

    /**
     * @param array<string> $categoryKeys
     *
     * @return array<string, \Generated\Shared\Transfer\CategoryTransfer>
     */
    public function getCategoriesIndexedByCategoryKey(array $categoryKeys): array;

    /**
     * @param array<int> $categoryIds
     *
     * @return array<int, \Generated\Shared\Transfer\CategoryTransfer>
     */
    public function getCategoriesIndexedByIdCategory(array $categoryIds): array;

    /**
     * @return array<string, int>
     */
    public function getStoreIdsIndexedByName(): array;

    /**
     * @return array<string, int>
     */
    public function getLocaleIdsIndexedByLocaleCode(): array;

    /**
     * @return array<string, int>
     */
    public function getCategoryTemplateIdsIndexedByName(): array;
}
