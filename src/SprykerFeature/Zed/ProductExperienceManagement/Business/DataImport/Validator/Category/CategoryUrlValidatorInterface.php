<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;

interface CategoryUrlValidatorInterface
{
    /**
     * @param array<int, string> $namesIndexedByIdLocale
     * @param array<int>|null $extraParentNodeIds
     */
    public function validateUrls(
        int $rowNumber,
        string $categoryKey,
        ?int $idCategory,
        array $namesIndexedByIdLocale,
        ?int $idParentCategoryNode,
        ?array $extraParentNodeIds,
    ): ImportRowValidationCollectionTransfer;
}
