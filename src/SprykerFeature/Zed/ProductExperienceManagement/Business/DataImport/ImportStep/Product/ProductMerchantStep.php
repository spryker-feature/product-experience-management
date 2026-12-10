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
use Orm\Zed\Merchant\Persistence\SpyMerchant;
use Orm\Zed\Merchant\Persistence\SpyMerchantQuery;
use Orm\Zed\MerchantProduct\Persistence\SpyMerchantProductAbstractQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class ProductMerchantStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;
    use TransactionTrait;

    /**
     * @var array<string, int|null>
     */
    protected static array $productAbstractIdCache = [];

    /**
     * @var array<string, \Orm\Zed\Merchant\Persistence\SpyMerchant|null>
     */
    protected static array $merchantCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productAbstractIdCache = [];
        static::$merchantCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $rowsByAbstractSku = [];

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $this->isSimpleProductImport($importStepRequestTransfer)) || !$this->hasMerchantColumn($row)) {
                continue;
            }

            $rowsByAbstractSku[$this->getAbstractSku($row)] = $row;
        }

        $processedProductAbstractIds = array_map($this->assignMerchant(...), array_values($rowsByAbstractSku));

        $this->getTransactionHandler()->handleTransaction(fn (): bool => $this->commit());
        $this->addPublishEvents($processedProductAbstractIds, $response);

        return $response;
    }

    /**
     * @param array<string, string> $row
     */
    protected function assignMerchant(array $row): ?int
    {
        $idProductAbstract = $this->findProductAbstractId($this->getAbstractSku($row));

        if ($idProductAbstract === null) {
            return null;
        }

        $merchantReference = $this->getMerchantReference($row);

        if ($merchantReference === '') {
            return $this->unassignMerchant($idProductAbstract);
        }

        $merchantEntity = $this->findMerchantEntity($merchantReference);

        if ($merchantEntity === null) {
            return null;
        }

        $merchantProductEntity = SpyMerchantProductAbstractQuery::create()
            ->filterByFkProductAbstract($idProductAbstract)
            ->findOneOrCreate();

        $merchantProductEntity->setFkMerchant($merchantEntity->getIdMerchant());

        $this->persist($merchantProductEntity);

        return $idProductAbstract;
    }

    protected function unassignMerchant(int $idProductAbstract): ?int
    {
        $merchantProductEntity = SpyMerchantProductAbstractQuery::create()
            ->filterByFkProductAbstract($idProductAbstract)
            ->findOne();

        if ($merchantProductEntity === null) {
            return null;
        }

        $this->remove($merchantProductEntity);

        return $idProductAbstract;
    }

    protected function findMerchantEntity(string $merchantReference): ?SpyMerchant
    {
        if (!array_key_exists($merchantReference, static::$merchantCache)) {
            static::$merchantCache[$merchantReference] = SpyMerchantQuery::create()
                ->filterByMerchantReference($merchantReference)
                ->findOne();
        }

        return static::$merchantCache[$merchantReference];
    }

    protected function findProductAbstractId(string $abstractSku): ?int
    {
        if (!array_key_exists($abstractSku, static::$productAbstractIdCache)) {
            static::$productAbstractIdCache[$abstractSku] = SpyProductAbstractQuery::create()
                ->filterBySku($abstractSku)
                ->findOne()
                ?->getIdProductAbstract();
        }

        return static::$productAbstractIdCache[$abstractSku];
    }

    /**
     * @param array<int|null> $productAbstractIds
     */
    protected function addPublishEvents(array $productAbstractIds, ImportStepResponseTransfer $response): void
    {
        foreach (array_unique(array_filter($productAbstractIds)) as $idProductAbstract) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );
        }
    }

    /**
     * @param array<string, string> $row
     */
    protected function getAbstractSku(array $row): string
    {
        $abstractSku = trim($row[static::COLUMN_ABSTRACT_SKU] ?? '');

        if ($abstractSku !== '') {
            return $abstractSku;
        }

        return trim($row[static::COLUMN_CONCRETE_SKU] ?? '');
    }

    /**
     * @param array<string, string> $row
     */
    protected function hasMerchantColumn(array $row): bool
    {
        return array_key_exists(static::COLUMN_MERCHANT, $row);
    }

    /**
     * @param array<string, string> $row
     */
    protected function getMerchantReference(array $row): string
    {
        return trim($row[static::COLUMN_MERCHANT] ?? '');
    }
}
