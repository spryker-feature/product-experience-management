<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;

interface ProductRowValidatorInterface
{
    /**
     * @return array<int, array<string>>
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array;
}
