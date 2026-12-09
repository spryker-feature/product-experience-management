<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberSearchDocumentMapperInterface
{
    /**
     * @param array<string, mixed> $searchDocumentSource
     */
    public function mapSearchDocumentSourceToCustomerItemNumberTransfer(
        array $searchDocumentSource,
        CustomerItemNumberTransfer $customerItemNumberTransfer,
    ): CustomerItemNumberTransfer;
}
