<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

class CustomerItemNumberProductConcreteExpander implements CustomerItemNumberProductConcreteExpanderInterface
{
    public function __construct(
        protected readonly CompanyUserClientInterface $companyUserClient,
        protected readonly CustomerItemNumberReaderInterface $customerItemNumberReader,
    ) {
    }

    /**
     * @param array<\Generated\Shared\Transfer\ProductConcreteTransfer> $productConcreteTransfers
     *
     * @return array<\Generated\Shared\Transfer\ProductConcreteTransfer>
     */
    public function expandProductConcreteTransfers(array $productConcreteTransfers): array
    {
        $productConcreteIds = [];

        foreach ($productConcreteTransfers as $productConcreteTransfer) {
            if ($productConcreteTransfer->getIdProductConcrete() !== null) {
                $productConcreteIds[] = $productConcreteTransfer->getIdProductConcrete();
            }
        }

        $itemNumbersByIdProductConcrete = $this->getItemNumbersByIdProductConcrete($productConcreteIds);

        foreach ($productConcreteTransfers as $productConcreteTransfer) {
            $productConcreteTransfer->setCustomerItemNumber($itemNumbersByIdProductConcrete[$productConcreteTransfer->getIdProductConcrete()] ?? null);
        }

        return $productConcreteTransfers;
    }

    /**
     * @param array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer> $productConcretePageSearchTransfers
     *
     * @return array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>
     */
    public function expandProductConcretePageSearchTransfers(array $productConcretePageSearchTransfers): array
    {
        $productConcreteIds = [];

        foreach ($productConcretePageSearchTransfers as $productConcretePageSearchTransfer) {
            if ($productConcretePageSearchTransfer->getCustomerItemNumber() === null && $productConcretePageSearchTransfer->getFkProduct() !== null) {
                $productConcreteIds[] = $productConcretePageSearchTransfer->getFkProduct();
            }
        }

        $itemNumbersByIdProductConcrete = $this->getItemNumbersByIdProductConcrete($productConcreteIds);

        if ($itemNumbersByIdProductConcrete === []) {
            return $productConcretePageSearchTransfers;
        }

        foreach ($productConcretePageSearchTransfers as $productConcretePageSearchTransfer) {
            if ($productConcretePageSearchTransfer->getCustomerItemNumber() !== null) {
                continue;
            }

            $productConcretePageSearchTransfer->setCustomerItemNumber($itemNumbersByIdProductConcrete[$productConcretePageSearchTransfer->getFkProduct()] ?? null);
        }

        return $productConcretePageSearchTransfers;
    }

    /**
     * @param list<int> $productConcreteIds
     *
     * @return array<int, string>
     */
    protected function getItemNumbersByIdProductConcrete(array $productConcreteIds): array
    {
        if ($productConcreteIds === []) {
            return [];
        }

        $companyUserTransfer = $this->companyUserClient->findCompanyUser();

        if ($companyUserTransfer === null) {
            return [];
        }

        // One read for all products of the quick order: the owner flag, then one search request by IDs.
        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setCompanyUser($companyUserTransfer)
                    ->setProductConcreteIds($productConcreteIds),
            ),
        );
        $itemNumbersByIdProductConcrete = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $itemNumbersByIdProductConcrete[$customerItemNumberTransfer->getIdProductConcreteOrFail()] = $customerItemNumberTransfer->getItemNumberOrFail();
        }

        return $itemNumbersByIdProductConcrete;
    }
}
