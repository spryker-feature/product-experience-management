<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Expander;

use ArrayObject;
use Spryker\Zed\Product\Business\ProductFacadeInterface;

class ProductConcreteCustomerItemNumberExpander implements ProductConcreteCustomerItemNumberExpanderInterface
{
    public function __construct(protected ProductFacadeInterface $productFacade)
    {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    public function expand(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $skus = $this->extractSkusWithoutProductConcreteId($customerItemNumberTransfers);

        $productConcreteIdsIndexedBySku = $skus === [] ? [] : $this->productFacade->getProductConcreteIdsByConcreteSkus($skus);

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIdProductConcrete() !== null || $customerItemNumberTransfer->getSku() === null) {
                continue;
            }

            $customerItemNumberTransfer->setIdProductConcrete($productConcreteIdsIndexedBySku[$customerItemNumberTransfer->getSku()] ?? null);
        }

        return $this->expandSkus($customerItemNumberTransfers);
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function expandSkus(ArrayObject $customerItemNumberTransfers): ArrayObject
    {
        $productConcreteIds = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIdProductConcrete() !== null) {
                $productConcreteIds[] = $customerItemNumberTransfer->getIdProductConcrete();
            }
        }

        if ($productConcreteIds === []) {
            return $customerItemNumberTransfers;
        }

        // PHP casts numeric SKUs to int array keys, so the flipped values are cast back to string below.
        $skusIndexedByProductConcreteId = array_flip($this->productFacade->getProductConcreteSkusByConcreteIds(array_values(array_unique($productConcreteIds))));

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            $sku = $skusIndexedByProductConcreteId[$customerItemNumberTransfer->getIdProductConcrete()] ?? null;

            if ($sku !== null) {
                $customerItemNumberTransfer->setSku((string)$sku);
            }
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     *
     * @return list<string>
     */
    protected function extractSkusWithoutProductConcreteId(ArrayObject $customerItemNumberTransfers): array
    {
        $skus = [];

        foreach ($customerItemNumberTransfers as $customerItemNumberTransfer) {
            if ($customerItemNumberTransfer->getIdProductConcrete() !== null || $customerItemNumberTransfer->getSku() === null) {
                continue;
            }

            $skus[] = $customerItemNumberTransfer->getSku();
        }

        return array_values(array_unique($skus));
    }
}
