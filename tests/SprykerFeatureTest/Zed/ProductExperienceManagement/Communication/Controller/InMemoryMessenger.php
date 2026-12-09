<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Controller;

use Generated\Shared\Transfer\MessageTransfer;

/**
 * The Zed messenger reaches the operator through the session, which a controller a test instantiates itself
 * has none of. This one keeps the messages instead, so a test can assert which one an action reported, where
 * `NullMessenger` of the kernel drops them.
 */
class InMemoryMessenger
{
    /**
     * @var list<\Generated\Shared\Transfer\MessageTransfer>
     */
    protected array $successMessageTransfers = [];

    /**
     * @var list<\Generated\Shared\Transfer\MessageTransfer>
     */
    protected array $errorMessageTransfers = [];

    /**
     * @var list<\Generated\Shared\Transfer\MessageTransfer>
     */
    protected array $infoMessageTransfers = [];

    public function addSuccessMessage(MessageTransfer $messageTransfer): void
    {
        $this->successMessageTransfers[] = $messageTransfer;
    }

    public function addErrorMessage(MessageTransfer $messageTransfer): void
    {
        $this->errorMessageTransfers[] = $messageTransfer;
    }

    public function addInfoMessage(MessageTransfer $messageTransfer): void
    {
        $this->infoMessageTransfers[] = $messageTransfer;
    }

    /**
     * @return list<\Generated\Shared\Transfer\MessageTransfer>
     */
    public function getSuccessMessageTransfers(): array
    {
        return $this->successMessageTransfers;
    }

    /**
     * @return list<\Generated\Shared\Transfer\MessageTransfer>
     */
    public function getErrorMessageTransfers(): array
    {
        return $this->errorMessageTransfers;
    }
}
