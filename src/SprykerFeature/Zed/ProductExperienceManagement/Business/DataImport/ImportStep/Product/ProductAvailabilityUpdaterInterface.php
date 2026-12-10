<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportStepResponseTransfer;

interface ProductAvailabilityUpdaterInterface
{
    public const string SKU_DATA_KEY_ID_PRODUCT = 'idProduct';

    public const string SKU_DATA_KEY_ABSTRACT_SKU = 'abstractSku';

    public const string SKU_DATA_KEY_IS_NEVER_OUT_OF_STOCK = 'isNeverOutOfStock';

    /**
     * @param array<string, array{idProduct: int, abstractSku: string, isNeverOutOfStock: bool}> $processedConcreteSkus concreteSku => data
     */
    public function updateAvailabilityForConcreteSkus(array $processedConcreteSkus, ImportStepResponseTransfer $response): void;
}
