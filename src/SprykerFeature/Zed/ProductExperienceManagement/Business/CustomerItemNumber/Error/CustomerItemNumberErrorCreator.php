<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error;

use Generated\Shared\Transfer\ErrorTransfer;

class CustomerItemNumberErrorCreator implements CustomerItemNumberErrorCreatorInterface
{
    /**
     * @param array<string, int|string> $parameters
     */
    public function createError(int|string $entityIdentifier, string $message, array $parameters = []): ErrorTransfer
    {
        return (new ErrorTransfer())
            ->setEntityIdentifier((string)$entityIdentifier)
            ->setMessage($message)
            ->setParameters($parameters);
    }
}
