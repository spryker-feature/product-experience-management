<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Error;

use Generated\Shared\Transfer\ErrorTransfer;

class CustomerItemNumberImportErrorMessageBuilder implements CustomerItemNumberImportErrorMessageBuilderInterface
{
    public function buildErrorMessage(ErrorTransfer $errorTransfer): string
    {
        return strtr((string)$errorTransfer->getMessage(), $this->getReplacements($errorTransfer->getParameters()));
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, string>
     */
    protected function getReplacements(array $parameters): array
    {
        $replacements = [];

        foreach ($parameters as $name => $value) {
            $replacements[(string)$name] = (string)$value;
        }

        return $replacements;
    }
}
