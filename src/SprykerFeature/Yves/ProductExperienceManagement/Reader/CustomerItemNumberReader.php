<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Reader;

use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCriteriaTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\ProductViewTransfer;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;

class CustomerItemNumberReader implements CustomerItemNumberReaderInterface
{
    protected const string KEY_BUNDLE_PRODUCT = 'bundleProduct';

    public function __construct(
        protected readonly CompanyUserClientInterface $companyUserClient,
        protected readonly ProductExperienceManagementClientInterface $productExperienceManagementClient,
    ) {
    }

    public function findCustomerItemNumber(ProductViewTransfer $productViewTransfer): ?string
    {
        $idProductConcrete = $productViewTransfer->getIdProductConcrete();

        if ($idProductConcrete === null) {
            return null;
        }

        $companyUserTransfer = $this->companyUserClient->findCompanyUser();

        if ($companyUserTransfer === null) {
            return null;
        }

        $customerItemNumberCollectionTransfer = $this->productExperienceManagementClient->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setCompanyUser($companyUserTransfer)
                    ->addIdProductConcrete($idProductConcrete),
            ),
        );

        return $customerItemNumberCollectionTransfer->getCustomerItemNumbers()->getIterator()->current()?->getItemNumber();
    }

    /**
     * @param iterable<\Generated\Shared\Transfer\ProductViewTransfer|\Generated\Shared\Transfer\ItemTransfer|array<string, mixed>> $productTransfers
     *
     * @return array<int, string>
     */
    public function getCustomerItemNumbersIndexedByIdProductConcrete(iterable $productTransfers): array
    {
        $productConcreteIds = [];

        foreach ($productTransfers as $productTransfer) {
            $productConcreteIds[] = $this->extractProductConcreteId($productTransfer);
        }

        return $this->readCustomerItemNumbersIndexedByIdProductConcrete($productConcreteIds);
    }

    /**
     * @param \Generated\Shared\Transfer\ProductViewTransfer|\Generated\Shared\Transfer\ItemTransfer|array<string, mixed> $productTransfer A grouped bundle is an array with the bundle product under the key `bundleProduct`.
     */
    protected function extractProductConcreteId(ProductViewTransfer|ItemTransfer|array $productTransfer): ?int
    {
        if (is_array($productTransfer)) {
            $bundleProductTransfer = $productTransfer[static::KEY_BUNDLE_PRODUCT] ?? null;

            return $bundleProductTransfer === null ? null : $this->extractProductConcreteId($bundleProductTransfer);
        }

        return $productTransfer instanceof ItemTransfer ? $productTransfer->getId() : $productTransfer->getIdProductConcrete();
    }

    /**
     * @param list<int|null> $productConcreteIds
     *
     * @return array<int, string>
     */
    protected function readCustomerItemNumbersIndexedByIdProductConcrete(array $productConcreteIds): array
    {
        $productConcreteIds = array_values(array_unique(array_filter($productConcreteIds, static fn (?int $idProductConcrete): bool => $idProductConcrete !== null)));
        $companyUserTransfer = $productConcreteIds === [] ? null : $this->companyUserClient->findCompanyUser();

        if ($companyUserTransfer === null) {
            return [];
        }

        $customerItemNumberCollectionTransfer = $this->productExperienceManagementClient->getCustomerItemNumberCollection(
            (new CustomerItemNumberCriteriaTransfer())->setCustomerItemNumberConditions(
                (new CustomerItemNumberConditionsTransfer())
                    ->setCompanyUser($companyUserTransfer)
                    ->setProductConcreteIds($productConcreteIds),
            ),
        );

        $itemNumbersIndexedByIdProductConcrete = [];

        foreach ($customerItemNumberCollectionTransfer->getCustomerItemNumbers() as $customerItemNumberTransfer) {
            $itemNumbersIndexedByIdProductConcrete[$customerItemNumberTransfer->getIdProductConcreteOrFail()] = $customerItemNumberTransfer->getItemNumberOrFail();
        }

        return $itemNumbersIndexedByIdProductConcrete;
    }
}
