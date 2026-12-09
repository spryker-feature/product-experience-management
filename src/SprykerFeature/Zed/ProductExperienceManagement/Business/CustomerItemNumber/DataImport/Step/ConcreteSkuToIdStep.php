<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\Step;

use Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet\CustomerItemNumberDataSetInterface;

class ConcreteSkuToIdStep implements DataImportStepInterface
{
    protected const int CACHE_SIZE = 1000;

    /**
     * @var array<string, int>
     */
    protected array $productConcreteIdCache = [];

    public function __construct(protected ProductFacadeInterface $productFacade)
    {
    }

    public function execute(DataSetInterface $dataSet): void
    {
        $concreteSku = (string)$dataSet[CustomerItemNumberDataSetInterface::COLUMN_CONCRETE_SKU];

        if (!isset($this->productConcreteIdCache[$concreteSku])) {
            $this->cacheProductConcreteId($concreteSku);
        }

        $dataSet[CustomerItemNumberDataSetInterface::KEY_ID_PRODUCT_CONCRETE] = $this->productConcreteIdCache[$concreteSku];
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException
     */
    protected function cacheProductConcreteId(string $concreteSku): void
    {
        $productConcreteIdsIndexedBySku = $this->productFacade->getProductConcreteIdsByConcreteSkus([$concreteSku]);

        if (!isset($productConcreteIdsIndexedBySku[$concreteSku])) {
            throw new EntityNotFoundException(sprintf('Concrete product with SKU "%s" not found.', $concreteSku));
        }

        if (count($this->productConcreteIdCache) >= static::CACHE_SIZE) {
            $this->productConcreteIdCache = [];
        }

        $this->productConcreteIdCache[$concreteSku] = (int)$productConcreteIdsIndexedBySku[$concreteSku];
    }
}
