<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizer;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group CustomerItemNumber
 * @group Normalizer
 * @group CustomerItemNumberNormalizerTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberNormalizerTest extends Unit
{
    public function testCreateGetsAnActiveNumberWhenTheCallerNamedNoStatus(): void
    {
        // Arrange
        $customerItemNumberTransfers = new ArrayObject([new CustomerItemNumberTransfer()]);

        // Act
        $normalizedCustomerItemNumberTransfers = (new CustomerItemNumberNormalizer())->normalizeForCreate($customerItemNumberTransfers);

        // Assert
        $this->assertTrue($normalizedCustomerItemNumberTransfers[0]->getIsActive());
    }

    public function testCreateKeepsTheInactiveStatusTheCallerChose(): void
    {
        // Arrange
        $customerItemNumberTransfers = new ArrayObject([
            (new CustomerItemNumberTransfer())->setIsActive(false),
        ]);

        // Act
        $normalizedCustomerItemNumberTransfers = (new CustomerItemNumberNormalizer())->normalizeForCreate($customerItemNumberTransfers);

        // Assert
        $this->assertFalse($normalizedCustomerItemNumberTransfers[0]->getIsActive());
    }

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Normalizer\CustomerItemNumberNormalizer::copyChangeTracking()
     */
    public function testUpdateLeavesTheStatusUnsetWhenTheCallerNamedNone(): void
    {
        // Arrange
        $customerItemNumberTransfers = new ArrayObject([
            (new CustomerItemNumberTransfer())->setIdCustomerItemNumber(1),
        ]);

        // Act
        $normalizedCustomerItemNumberTransfers = (new CustomerItemNumberNormalizer())->normalizeForUpdate($customerItemNumberTransfers);

        // Assert
        $this->assertNull($normalizedCustomerItemNumberTransfers[0]->getIsActive());
    }
}
