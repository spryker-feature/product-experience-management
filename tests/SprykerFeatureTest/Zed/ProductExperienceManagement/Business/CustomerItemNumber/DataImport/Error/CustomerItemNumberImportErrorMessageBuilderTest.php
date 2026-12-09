<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Error;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ErrorTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Error\CustomerItemNumberImportErrorMessageBuilder;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group CustomerItemNumber
 * @group DataImport
 * @group Error
 * @group CustomerItemNumberImportErrorMessageBuilderTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberImportErrorMessageBuilderTest extends Unit
{
    protected CustomerItemNumberImportErrorMessageBuilder $customerItemNumberImportErrorMessageBuilder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerItemNumberImportErrorMessageBuilder = new CustomerItemNumberImportErrorMessageBuilder();
    }

    public function testBuildErrorMessageReplacesTheParameters(): void
    {
        // Act
        $limitErrorMessage = $this->customerItemNumberImportErrorMessageBuilder->buildErrorMessage(
            (new ErrorTransfer())
                ->setMessage(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_LIMIT_EXCEEDED)
                ->setParameters([SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_LIMIT => 20000]),
        );
        $lengthErrorMessage = $this->customerItemNumberImportErrorMessageBuilder->buildErrorMessage(
            (new ErrorTransfer())
                ->setMessage(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_TOO_LONG)
                ->setParameters([SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_PARAMETER_MAX => 255]),
        );

        // Assert
        $this->assertSame('You can save max. 20000 item numbers.', $limitErrorMessage);
        $this->assertSame('The item number can have max. 255 characters.', $lengthErrorMessage);
    }

    public function testBuildErrorMessageReturnsAMessageWithoutParametersUnchanged(): void
    {
        // Act
        $errorMessage = $this->customerItemNumberImportErrorMessageBuilder->buildErrorMessage(
            (new ErrorTransfer())->setMessage(SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_OWNER_NOT_FOUND),
        );

        // Assert
        $this->assertSame('Owner not found.', $errorMessage);
    }
}
