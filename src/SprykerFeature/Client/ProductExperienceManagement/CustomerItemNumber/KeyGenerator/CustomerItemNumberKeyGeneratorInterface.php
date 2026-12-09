<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\KeyGenerator;

interface CustomerItemNumberKeyGeneratorInterface
{
    public function generateOwnerFlagKey(string $ownerKey): string;

    public function generateSearchDocumentId(string $ownerKey, int $idProductConcrete): string;
}
