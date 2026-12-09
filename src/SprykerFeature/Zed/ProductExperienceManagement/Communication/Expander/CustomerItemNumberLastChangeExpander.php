<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Expander;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\User\Business\UserFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

class CustomerItemNumberLastChangeExpander implements CustomerItemNumberLastChangeExpanderInterface
{
    protected const string FORMAT_USER_NAME = '%s %s';

    public function __construct(protected UserFacadeInterface $userFacade)
    {
    }

    public function expand(CustomerItemNumberTransfer $customerItemNumberTransfer): CustomerItemNumberTransfer
    {
        return $customerItemNumberTransfer
            ->setSource(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE)
            ->setUpdatedBy($this->getCurrentUserName());
    }

    protected function getCurrentUserName(): string
    {
        $userTransfer = $this->userFacade->getCurrentUser();

        $userName = trim(sprintf(
            static::FORMAT_USER_NAME,
            (string)$userTransfer->getFirstName(),
            (string)$userTransfer->getLastName(),
        ));

        if ($userName !== '') {
            return $userName;
        }

        return (string)$userTransfer->getUsername();
    }
}
