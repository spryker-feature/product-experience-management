<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Publisher;

interface CustomerItemNumberOwnerFlagWriterInterface
{
    /**
     * @param list<string> $ownerKeys
     */
    public function refreshOwnerFlags(array $ownerKeys): void;
}
