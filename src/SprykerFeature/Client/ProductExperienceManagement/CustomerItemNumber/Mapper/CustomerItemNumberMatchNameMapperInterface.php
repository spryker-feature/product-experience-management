<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberMatchNameMapperInterface
{
    public function mapCustomerItemNumberTransferToMatchName(CustomerItemNumberTransfer $customerItemNumberTransfer, int $matchedLength): string;

    /**
     * @return array<string, string|int>|null Keys: `CustomerItemNumberMatchNameMapper::KEY_*`. Null for a name of another query.
     */
    public function findSuggestionDataByMatchName(string $matchName): ?array;
}
