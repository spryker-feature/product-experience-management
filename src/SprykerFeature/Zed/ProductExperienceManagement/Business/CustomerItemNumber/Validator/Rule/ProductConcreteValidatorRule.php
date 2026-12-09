<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Validator\Rule;

use ArrayObject;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Persistence\ProductExperienceManagementRepositoryInterface;

class ProductConcreteValidatorRule implements CustomerItemNumberValidatorRuleInterface
{
    public function __construct(
        protected ProductExperienceManagementRepositoryInterface $productExperienceManagementRepository,
        protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator,
    ) {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function validate(ArrayObject $customerItemNumberTransfers): ErrorCollectionTransfer
    {
        $errorCollectionTransfer = new ErrorCollectionTransfer();
        $existingProductConcreteIds = array_flip($this->productExperienceManagementRepository->getExistingProductConcreteIds(
            $this->extractProductConcreteIds($customerItemNumberTransfers),
        ));

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $idProductConcrete = $customerItemNumberTransfer->getIdProductConcrete();

            if ($idProductConcrete !== null && isset($existingProductConcreteIds[$idProductConcrete])) {
                continue;
            }

            $errorCollectionTransfer->addError(
                $this->customerItemNumberErrorCreator->createError($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_NOT_FOUND),
            );
        }

        return $errorCollectionTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return list<int>
     */
    protected function extractProductConcreteIds(ArrayObject $customerItemNumberTransfers): array
    {
        $productConcreteIds = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIdProductConcrete() === null) {
                continue;
            }

            $productConcreteIds[] = $customerItemNumberTransfer->getIdProductConcrete();
        }

        return array_values(array_unique($productConcreteIds));
    }
}
