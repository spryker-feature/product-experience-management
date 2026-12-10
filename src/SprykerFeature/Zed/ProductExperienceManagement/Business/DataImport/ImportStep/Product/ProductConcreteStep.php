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
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;

class ProductConcreteStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    protected const string KEY_CONCRETE_SKU = 'concreteSku';

    protected const string KEY_ABSTRACT_SKU = 'abstractSku';

    /**
     * @var array<string, int|null>
     */
    protected static array $productAbstractIdCache = [];

    /**
     * @var array<string, \Orm\Zed\Product\Persistence\SpyProduct>
     */
    protected static array $productConcreteEntityCache = [];

    public function __construct(
        protected ProductExperienceManagementConfig $config,
        protected UtilEncodingServiceInterface $utilEncodingService,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productAbstractIdCache = [];
        static::$productConcreteEntityCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $processedSkus = [];

        foreach ($rows as $row) {
            if (!$this->isConcreteRow($row)) {
                continue;
            }

            $processedSkus[] = $this->upsertProductConcreteEntity($row);
        }

        $this->commit();
        $this->addPublishEvents(array_filter($processedSkus), $response);

        return $response;
    }

    /**
     * @param array<array<string, string>> $processedSkus
     */
    protected function addPublishEvents(array $processedSkus, ImportStepResponseTransfer $response): void
    {
        if ($processedSkus === []) {
            return;
        }

        $concreteSkus = array_unique(array_column($processedSkus, static::KEY_CONCRETE_SKU));
        $abstractSkus = array_unique(array_column($processedSkus, static::KEY_ABSTRACT_SKU));

        $concreteEntities = SpyProductQuery::create()
            ->filterBySku_In($concreteSkus)
            ->find();

        foreach ($concreteEntities as $entity) {
            $idProduct = $entity->getIdProduct();

            if ($idProduct === null) {
                continue;
            }

            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_CONCRETE_PUBLISH)->setEntityId($idProduct),
            );
        }

        $abstractEntities = SpyProductAbstractQuery::create()
            ->filterBySku_In($abstractSkus)
            ->find();

        foreach ($abstractEntities as $entity) {
            $idProductAbstract = $entity->getIdProductAbstract();

            if ($idProductAbstract === null) {
                continue;
            }

            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );
        }
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string>|null
     */
    protected function upsertProductConcreteEntity(array $row): ?array
    {
        $concreteSku = $this->getConcreteSku($row);
        $abstractSku = $this->getAbstractSku($row);
        $idProductAbstract = $this->findProductAbstractId($abstractSku);

        if ($idProductAbstract === null) {
            return null;
        }

        if (!isset(static::$productConcreteEntityCache[$concreteSku])) {
            static::$productConcreteEntityCache[$concreteSku] = SpyProductQuery::create()
                ->filterBySku($concreteSku)
                ->findOneOrCreate();
        }

        $entity = static::$productConcreteEntityCache[$concreteSku];
        $entity->setSku($concreteSku);
        $entity->setFkProductAbstract($idProductAbstract);
        $entity->setIsActive($this->getIsActive($row));
        $entity->setAttributes((string)$this->utilEncodingService->encodeJson($this->buildAttributes($row)));

        if ($entity->isNew() || $entity->isModified()) {
            $this->persist($entity);
        }

        return [static::KEY_ABSTRACT_SKU => $abstractSku, static::KEY_CONCRETE_SKU => $concreteSku];
    }

    protected function findProductAbstractId(string $abstractSku): ?int
    {
        if (!array_key_exists($abstractSku, static::$productAbstractIdCache)) {
            $entity = SpyProductAbstractQuery::create()
                ->filterBySku($abstractSku)
                ->findOne();

            static::$productAbstractIdCache[$abstractSku] = $entity?->getIdProductAbstract();
        }

        return static::$productAbstractIdCache[$abstractSku];
    }

    /**
     * @param array<string, string> $row
     */
    protected function getIsActive(array $row): bool
    {
        return $this->getProductStatus($row) === $this->config->getProductConcreteStatusActive();
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    protected function buildAttributes(array $row): array
    {
        $attributes = [];

        foreach ($row as $header => $value) {
            if (!preg_match(static::ATTRIBUTE_COLUMN_PATTERN, $header)) {
                continue;
            }

            foreach ($this->parseAttributes($value) as $key => $attrValue) {
                $attributes[$key] = $attrValue;
            }
        }

        return $attributes;
    }
}
