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
use Orm\Zed\Tax\Persistence\SpyTaxSetQuery;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class ProductAbstractStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    public function __construct(protected UtilEncodingServiceInterface $utilEncodingService)
    {
    }

    /**
     * @var array<string, \Orm\Zed\Product\Persistence\SpyProductAbstract>
     */
    protected static array $productAbstractEntityCache = [];

    /**
     * @var array<string, int>|null
     */
    protected static ?array $taxSetIdsIndexedByNameCache = null;

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productAbstractEntityCache = [];
        static::$taxSetIdsIndexedByNameCache = null;
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $isSimpleProductImport = $this->isSimpleProductImport($importStepRequestTransfer);
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $processedSkuList = [];

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $isSimpleProductImport)) {
                continue;
            }

            $processedSkuList[] = $this->upsertProductAbstractEntity($row);
        }

        $this->commit();
        $this->addPublishEvents($processedSkuList, $response);

        return $response;
    }

    /**
     * @param array<string, string> $row
     */
    protected function getTaxSetName(array $row): string
    {
        return trim($row[static::COLUMN_TAX_SET_NAME] ?? '');
    }

    /**
     * @param array<string, string> $row
     */
    protected function findTaxSetId(array $row): ?int
    {
        return $this->getTaxSetIdsIndexedByName()[$this->getTaxSetName($row)] ?? null;
    }

    /**
     * @param array<string, string> $row
     */
    protected function upsertProductAbstractEntity(array $row): string
    {
        $abstractSku = $this->getAbstractSku($row);
        $taxSetId = $this->findTaxSetId($row);

        if (!isset(static::$productAbstractEntityCache[$abstractSku])) {
            static::$productAbstractEntityCache[$abstractSku] = SpyProductAbstractQuery::create()
                ->filterBySku($abstractSku)
                ->findOneOrCreate();
        }

        $productAbstractEntity = static::$productAbstractEntityCache[$abstractSku];
        $productAbstractEntity->setSku($abstractSku);
        $productAbstractEntity->setAttributes($this->buildAttributes($row));
        $productAbstractEntity->setApprovalStatus($this->getApprovalStatus($row));

        $productAbstractEntity->setFkTaxSet($taxSetId);

        if ($productAbstractEntity->isNew() || $productAbstractEntity->isModified()) {
            $this->persist($productAbstractEntity);
        }

        return $abstractSku;
    }

    /**
     * @param array<string> $skuList
     */
    protected function addPublishEvents(array $skuList, ImportStepResponseTransfer $response): void
    {
        if ($skuList === []) {
            return;
        }

        $entities = SpyProductAbstractQuery::create()
            ->filterBySku_In(array_unique($skuList))
            ->find();

        foreach ($entities as $entity) {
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
     * @return array<string, int>
     */
    protected function getTaxSetIdsIndexedByName(): array
    {
        if (static::$taxSetIdsIndexedByNameCache !== null) {
            return static::$taxSetIdsIndexedByNameCache;
        }

        static::$taxSetIdsIndexedByNameCache = [];

        foreach (SpyTaxSetQuery::create()->find() as $taxSetEntity) {
            $taxSetName = $taxSetEntity->getName();

            if ($taxSetName !== null) {
                static::$taxSetIdsIndexedByNameCache[$taxSetName] = $taxSetEntity->getIdTaxSet();
            }
        }

        return static::$taxSetIdsIndexedByNameCache;
    }

    /**
     * @param array<string, string> $row
     */
    protected function buildAttributes(array $row): string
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

        return (string)$this->utilEncodingService->encodeJson($attributes);
    }
}
