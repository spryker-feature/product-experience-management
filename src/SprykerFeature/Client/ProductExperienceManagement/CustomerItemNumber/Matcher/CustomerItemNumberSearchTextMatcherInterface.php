<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Matcher;

interface CustomerItemNumberSearchTextMatcherInterface
{
    /**
     * @param list<string> $searchTexts
     *
     * @return array<string, \Generated\Shared\Transfer\CustomerItemNumberCollectionTransfer> Keys: the normalized search texts that matched (`mb_strtolower(trim())`).
     */
    public function findCustomerItemNumbersBySearchTexts(string $ownerKey, array $searchTexts): array;

    public function normalizeSearchText(string $searchText): string;
}
