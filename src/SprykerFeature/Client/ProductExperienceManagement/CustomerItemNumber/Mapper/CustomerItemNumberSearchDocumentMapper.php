<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberSearchDocumentMapper implements CustomerItemNumberSearchDocumentMapperInterface
{
    /**
     * @param array<string, mixed> $searchDocumentSource
     */
    public function mapSearchDocumentSourceToCustomerItemNumberTransfer(
        array $searchDocumentSource,
        CustomerItemNumberTransfer $customerItemNumberTransfer,
    ): CustomerItemNumberTransfer {
        [$ownerKey, $itemNumber] = explode(
            ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_OWNER_NUMBER_SEPARATOR,
            (string)($searchDocumentSource[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_OWNER_NUMBER] ?? ''),
            2,
        ) + [1 => ''];

        return $customerItemNumberTransfer
            ->setOwnerKey($ownerKey)
            ->setItemNumber($itemNumber)
            ->setIdProductConcrete((int)$searchDocumentSource[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_CONCRETE])
            ->setIdProductAbstract((int)$searchDocumentSource[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_ID_PRODUCT_ABSTRACT])
            ->setSku((string)$searchDocumentSource[ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_SEARCH_FIELD_SKU]);
    }
}
