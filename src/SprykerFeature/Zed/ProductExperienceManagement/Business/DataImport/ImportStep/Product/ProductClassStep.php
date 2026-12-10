<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductClass;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductClassQuery;
use Orm\Zed\SelfServicePortal\Persistence\SpyProductToProductClassQuery;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductClassStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    /**
     * @var array<string, int|null>
     */
    protected static array $productConcreteIdCache = [];

    /**
     * @var array<string, \Orm\Zed\SelfServicePortal\Persistence\SpyProductClass|null>
     */
    protected static array $productClassEntityCache = [];

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productConcreteIdCache = [];
        static::$productClassEntityCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        if (!$this->canImportSelfServiceContext()) {
            return $response;
        }

        $processedProductIds = [];

        foreach ($rows as $row) {
            $processedProductIds[] = $this->assignProductClasses($row);
        }

        $this->commit();
        $this->addPublishEvents($processedProductIds, $response);

        return $response;
    }

    /**
     * @param array<string, string> $row
     */
    protected function assignProductClasses(array $row): ?int
    {
        $productClassesValue = $this->getProductClasses($row);

        if ($productClassesValue === '') {
            return null;
        }

        $concreteSku = $this->getConcreteSku($row);

        if ($concreteSku === '') {
            return null;
        }

        $idProduct = $this->findProductConcreteId($concreteSku);

        if ($idProduct === null) {
            return null;
        }

        foreach ($this->productRowReader->getListValues($productClassesValue) as $classKey) {
            $productClassEntity = $this->findProductClassEntity($classKey);

            if ($productClassEntity === null) {
                continue;
            }

            $idProductClass = $productClassEntity->getIdProductClass();

            $relation = SpyProductToProductClassQuery::create()
                ->filterByFkProduct($idProduct)
                ->filterByFkProductClass($idProductClass)
                ->findOneOrCreate();

            if ($relation->isNew()) {
                $this->persist($relation);
            }
        }

        return $idProduct;
    }

    protected function findProductClassEntity(string $classKey): ?SpyProductClass
    {
        if (!array_key_exists($classKey, static::$productClassEntityCache)) {
            static::$productClassEntityCache[$classKey] = SpyProductClassQuery::create()
                ->filterByKey($classKey)
                ->findOne();
        }

        return static::$productClassEntityCache[$classKey];
    }

    protected function findProductConcreteId(string $concreteSku): ?int
    {
        if (!array_key_exists($concreteSku, static::$productConcreteIdCache)) {
            static::$productConcreteIdCache[$concreteSku] = SpyProductQuery::create()
                ->filterBySku($concreteSku)
                ->findOne()
                ?->getIdProduct();
        }

        return static::$productConcreteIdCache[$concreteSku];
    }

    /**
     * @param array<int|null> $productIds
     */
    protected function addPublishEvents(array $productIds, ImportStepResponseTransfer $response): void
    {
        foreach (array_unique(array_filter($productIds)) as $idProduct) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_CONCRETE_PUBLISH)->setEntityId($idProduct),
            );
        }
    }

    /**
     * @param array<string, string> $row
     */
    protected function getProductClasses(array $row): string
    {
        return trim($row[static::COLUMN_PRODUCT_CLASSES] ?? '');
    }

    /**
     * Checks whether the product class Propel entities are available at runtime.
     * This allows the step to work out of the box when SelfServicePortal is installed,
     * without introducing a hard composer dependency on it. Will be refactored in future
     */
    protected function canImportSelfServiceContext(): bool
    {
        if (class_exists(SpyProductClassQuery::class) && class_exists(SpyProductToProductClassQuery::class)) {
            return true;
        }

        return false;
    }
}
