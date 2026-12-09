<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\Sales;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use SprykerFeature\Service\ProductExperienceManagement\ProductExperienceManagementServiceInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Reader\CustomerItemNumberReaderInterface;

class SalesOrderCustomerItemNumberExpander implements SalesOrderCustomerItemNumberExpanderInterface
{
    public function __construct(
        protected ProductExperienceManagementServiceInterface $productExperienceManagementService,
        protected CustomerItemNumberReaderInterface $customerItemNumberReader,
    ) {
    }

    /**
     * An order amendment runs this hook again, on a quote that carries the items of the original order. A line
     * that is already stored keeps the number it was given at placement, so a mapping edited afterwards cannot
     * reach it and a colleague amending the order cannot replace it with their own owner's number (AC2). Only a
     * line that is being created now gets the mapping that is valid today.
     */
    public function expandQuoteItemsWithCustomerItemNumbers(QuoteTransfer $quoteTransfer): QuoteTransfer
    {
        $newItemTransfers = $this->getItemsNotStoredOnTheOrderYet($quoteTransfer);

        if ($newItemTransfers === []) {
            return $quoteTransfer;
        }

        $ownerKey = $this->resolveOwnerKey($quoteTransfer);
        $itemNumbersIndexedByIdProductConcrete = $ownerKey === null
            ? []
            : $this->getItemNumbersIndexedByIdProductConcrete($newItemTransfers, $ownerKey);

        foreach ($newItemTransfers as $itemTransfer) {
            $itemTransfer->setCustomerItemNumber($itemNumbersIndexedByIdProductConcrete[$itemTransfer->getId()] ?? null);
        }

        return $quoteTransfer;
    }

    protected function resolveOwnerKey(QuoteTransfer $quoteTransfer): ?string
    {
        $companyUserTransfer = $quoteTransfer->getCustomer()?->getCompanyUserTransfer();

        if ($companyUserTransfer === null) {
            return null;
        }

        return $this->productExperienceManagementService->buildCustomerItemNumberOwner(
            (new CustomerItemNumberOwnerTransfer())
                ->setIdCompany($companyUserTransfer->getFkCompany())
                ->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnit())
                ->setIdCustomer($companyUserTransfer->getFkCustomer()),
        )->getOwnerKey();
    }

    /**
     * @return list<\Generated\Shared\Transfer\ItemTransfer>
     */
    protected function getItemsNotStoredOnTheOrderYet(QuoteTransfer $quoteTransfer): array
    {
        $newItemTransfers = [];

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            if ($itemTransfer->getIdSalesOrderItem() === null) {
                $newItemTransfers[] = $itemTransfer;
            }
        }

        return $newItemTransfers;
    }

    /**
     * @param list<\Generated\Shared\Transfer\ItemTransfer> $itemTransfers
     *
     * @return array<int, string>
     */
    protected function getItemNumbersIndexedByIdProductConcrete(array $itemTransfers, string $ownerKey): array
    {
        $productConcreteIds = $this->extractProductConcreteIds($itemTransfers);

        if ($productConcreteIds === []) {
            return [];
        }

        $customerItemNumberCriteriaTransfer = (new CustomerItemNumberCriteriaTransfer())
            ->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setOwnerKeys([$ownerKey])
                    ->setIsActive(true)
                    ->setProductConcreteIds($productConcreteIds),
            );

        $itemNumbersIndexedByIdProductConcrete = [];
        $customerItemNumberCollectionTransfer = $this->customerItemNumberReader->getCustomerItemNumberCollection($customerItemNumberCriteriaTransfer);

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $itemNumbersIndexedByIdProductConcrete[$customerItemNumberTransfer->getIdProductConcreteOrFail()] = $customerItemNumberTransfer->getItemNumberOrFail();
        }

        return $itemNumbersIndexedByIdProductConcrete;
    }

    /**
     * @param list<\Generated\Shared\Transfer\ItemTransfer> $itemTransfers
     *
     * @return list<int>
     */
    protected function extractProductConcreteIds(array $itemTransfers): array
    {
        $productConcreteIds = [];

        foreach ($itemTransfers as $itemTransfer) {
            $idProductConcrete = $itemTransfer->getId();

            if ($idProductConcrete !== null) {
                $productConcreteIds[$idProductConcrete] = $idProductConcrete;
            }
        }

        return array_values($productConcreteIds);
    }
}
