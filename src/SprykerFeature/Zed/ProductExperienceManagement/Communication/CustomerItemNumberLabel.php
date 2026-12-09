<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication;

use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;

/**
 * The status column, the source column and the two filters above the list name the same values, so a label
 * the list shows and a label the filter offers can never be two different words.
 */
class CustomerItemNumberLabel
{
    public const string LABEL_ACTIVE = 'Active';

    public const string LABEL_INACTIVE = 'Inactive';

    public const array STATUS_CHOICES = [
        self::LABEL_ACTIVE => true,
        self::LABEL_INACTIVE => false,
    ];

    public const array SOURCE_LABELS = [
        SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_IMPORT => 'Import',
        SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_BACK_OFFICE => 'Back Office',
        SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SOURCE_STOREFRONT => 'Storefront',
    ];
}
