<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Translator;

use ArrayObject;

interface CustomerItemNumberErrorMessageTranslatorInterface
{
    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\ErrorTransfer> $errorTransfers
     *
     * @return list<string>
     */
    public function translateErrors(ArrayObject $errorTransfers): array;
}
