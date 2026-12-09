<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Zed;

use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class ProductExperienceManagementStub implements ProductExperienceManagementStubInterface
{
    public function __construct(protected readonly ZedRequestClientInterface $zedRequestClient)
    {
    }

    public function saveCustomerItemNumberCollection(
        CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        /** @var \Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer */
        $customerItemNumberCollectionResponseTransfer = $this->zedRequestClient->call(
            '/product-experience-management/gateway/save-customer-item-number-collection',
            $customerItemNumberCollectionRequestTransfer,
        );

        return $customerItemNumberCollectionResponseTransfer;
    }

    public function deleteCustomerItemNumberCollection(
        CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer,
    ): CustomerItemNumberCollectionResponseTransfer {
        /** @var \Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer */
        $customerItemNumberCollectionResponseTransfer = $this->zedRequestClient->call(
            '/product-experience-management/gateway/delete-customer-item-number-collection',
            $customerItemNumberCollectionDeleteRequestTransfer,
        );

        return $customerItemNumberCollectionResponseTransfer;
    }
}
