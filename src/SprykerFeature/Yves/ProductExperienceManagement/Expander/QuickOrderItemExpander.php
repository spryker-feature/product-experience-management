<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Expander;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\QuickOrderItemTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;

class QuickOrderItemExpander implements QuickOrderItemExpanderInterface
{
    /**
     * @uses \Spryker\Client\ProductStorage\ProductConcreteSearch\ProductConcreteStorageCatalogSearcher::MAPPING_TYPE_SKU
     */
    protected const string MAPPING_TYPE_SKU = 'sku';

    protected const string KEY_SKU = 'sku';

    public function __construct(
        protected readonly CompanyUserClientInterface $companyUserClient,
        protected readonly ProductExperienceManagementClientInterface $productExperienceManagementClient,
        protected readonly ProductStorageClientInterface $productStorageClient,
        protected readonly LocaleClientInterface $localeClient,
    ) {
    }

    /**
     * @param list<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return list<\Generated\Shared\Transfer\QuickOrderItemTransfer>
     */
    public function expandQuickOrderItems(array $quickOrderItemTransfers): array
    {
        $skusByItemNumber = $this->getSkusByItemNumber($quickOrderItemTransfers);

        if ($skusByItemNumber === []) {
            return $quickOrderItemTransfers;
        }

        $existingSkus = $this->getExistingSkus(array_keys($skusByItemNumber));
        $expandedQuickOrderItemTransfers = [];

        foreach ($quickOrderItemTransfers as $quickOrderItemTransfer) {
            $value = trim((string)$quickOrderItemTransfer->getSku());
            $mappedSku = $skusByItemNumber[$this->normalize($value)] ?? null;

            if ($mappedSku === null) {
                $expandedQuickOrderItemTransfers[] = $quickOrderItemTransfer;

                continue;
            }

            // The item-number match comes first; the buyer deletes the row that is not needed.
            $expandedQuickOrderItemTransfers[] = (new QuickOrderItemTransfer())
                ->fromArray($quickOrderItemTransfer->toArray(), true)
                ->setSku($mappedSku);

            if (isset($existingSkus[$this->normalize($value)]) && $this->normalize($mappedSku) !== $this->normalize($value)) {
                $expandedQuickOrderItemTransfers[] = $quickOrderItemTransfer;
            }
        }

        return $expandedQuickOrderItemTransfers;
    }

    /**
     * @param list<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return array<string, string> Keys are the normalized item numbers, values are the SKUs of the mapped product concretes.
     */
    protected function getSkusByItemNumber(array $quickOrderItemTransfers): array
    {
        $values = [];

        foreach ($quickOrderItemTransfers as $quickOrderItemTransfer) {
            $value = trim((string)$quickOrderItemTransfer->getSku());

            if ($value !== '') {
                $values[$this->normalize($value)] = $value;
            }
        }

        if ($values === []) {
            return [];
        }

        $companyUserTransfer = $this->companyUserClient->findCompanyUser();

        if ($companyUserTransfer === null) {
            return [];
        }

        // One read for all rows: the owner flag, then one search request for all values.
        $customerItemNumberCollectionTransfer = $this->productExperienceManagementClient->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setCompanyUser($companyUserTransfer)
                    ->setItemNumbers(array_values($values)),
            ),
        );
        $skusByItemNumber = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $skusByItemNumber[$this->normalize($customerItemNumberTransfer->getItemNumberOrFail())] = $customerItemNumberTransfer->getSkuOrFail();
        }

        return $skusByItemNumber;
    }

    /**
     * @param list<string> $itemNumbers
     *
     * @return array<string, true> Keys are the normalized item numbers that are also the SKU of a product concrete.
     */
    protected function getExistingSkus(array $itemNumbers): array
    {
        $productConcreteStorageData = $this->productStorageClient->getBulkProductConcreteStorageDataByMapping(
            static::MAPPING_TYPE_SKU,
            $itemNumbers,
            $this->localeClient->getCurrentLocale(),
        );
        $existingSkus = [];

        foreach ($productConcreteStorageData as $productConcreteData) {
            $existingSkus[$this->normalize((string)($productConcreteData[static::KEY_SKU] ?? ''))] = true;
        }

        return $existingSkus;
    }

    protected function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
