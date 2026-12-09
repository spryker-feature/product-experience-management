<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Exception;

use RuntimeException;
use Throwable;

class CustomerItemNumberWriteFailedException extends RuntimeException
{
    public function __construct(
        protected int|string $entityIdentifier,
        protected string $errorMessage,
        ?Throwable $previous = null,
    ) {
        parent::__construct($errorMessage, 0, $previous);
    }

    public function getEntityIdentifier(): int|string
    {
        return $this->entityIdentifier;
    }

    public function getErrorMessage(): string
    {
        return $this->errorMessage;
    }
}
