<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;

interface CustomerItemNumberReplacementHintReaderInterface
{
    public const string KEY_TEXT = 'text';

    public const string KEY_IS_EMPHASISED = 'isEmphasised';

    /**
     * @return list<array{text: string, isEmphasised: bool}>
     */
    public function findHintSegments(CustomerItemNumberTransfer $customerItemNumberTransfer): array;
}
