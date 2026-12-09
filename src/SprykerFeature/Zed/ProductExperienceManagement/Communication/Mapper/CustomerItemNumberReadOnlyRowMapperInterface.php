<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberReadOnlyRowMapperInterface
{
    /**
     * The owner and the product of a stored row cannot change, so the edit page shows them as text that
     * links to the page each one is managed on. Only the owner fields of the configured level are returned.
     * A row whose target page cannot be addressed carries a null url and is shown as plain text.
     *
     * @return list<array{label: string, value: string, url: string|null}>
     */
    public function mapCustomerItemNumberToReadOnlyRows(CustomerItemNumberTransfer $customerItemNumberTransfer): array;
}
