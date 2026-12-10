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
use Orm\Zed\Product\Persistence\SpyProductLocalizedAttributesQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class ProductConcreteLocalizedAttributesStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    protected const string PATTERN_NAME_LOCALE = '/^name\.([a-z]{2}_[a-z]{2})$/';

    public function __construct(
        protected UtilEncodingServiceInterface $utilEncodingService,
    ) {
    }

    /**
     * @var array<string, \Orm\Zed\Product\Persistence\SpyProduct|null>
     */
    protected static array $productConcreteEntityCache = [];

    /**
     * @var array<string, int|null>
     */
    protected static array $localeCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productConcreteEntityCache = [];
        static::$localeCache = [];
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        $processedProductIds = [];

        foreach ($rows as $rowNumber => $row) {
            if (!$this->isConcreteRow($row)) {
                continue;
            }

            $concreteSku = $this->getConcreteSku($row);
            $idProduct = $this->findProductConcreteId($concreteSku);

            if ($idProduct === null) {
                continue;
            }

            $this->upsertLocalizedAttributes($idProduct, $row);
            $processedProductIds[] = $idProduct;
        }

        $this->commit();
        $this->addPublishEvents($processedProductIds, $response);

        return $response;
    }

    protected function findProductConcreteId(string $concreteSku): ?int
    {
        if (!array_key_exists($concreteSku, static::$productConcreteEntityCache)) {
            static::$productConcreteEntityCache[$concreteSku] = SpyProductQuery::create()
                ->filterBySku($concreteSku)
                ->findOne();
        }

        return static::$productConcreteEntityCache[$concreteSku]?->getIdProduct();
    }

    /**
     * @param array<string, string> $row
     */
    protected function upsertLocalizedAttributes(int $idProduct, array $row): void
    {
        foreach ($row as $header => $value) {
            if (!preg_match(static::PATTERN_NAME_LOCALE, $header, $matches)) {
                continue;
            }

            $localeCode = $matches[1];

            if (!array_key_exists($localeCode, static::$localeCache)) {
                static::$localeCache[$localeCode] = $this->findLocaleIdByLocaleCode($localeCode);
            }

            $idLocale = static::$localeCache[$localeCode];

            if ($idLocale === null) {
                continue;
            }

            $localizedEntity = SpyProductLocalizedAttributesQuery::create()
                ->filterByFkProduct($idProduct)
                ->filterByFkLocale($idLocale)
                ->findOneOrCreate();

            $localizedEntity->setFkProduct($idProduct);
            $localizedEntity->setFkLocale($idLocale);
            $localizedEntity->setName($value);

            $descriptionKey = sprintf('description.%s', $localeCode);
            if (array_key_exists($descriptionKey, $row)) {
                $localizedEntity->setDescription($row[$descriptionKey]);
            }

            $attributesKey = sprintf('attributes.%s', $localeCode);
            if (array_key_exists($attributesKey, $row) || $localizedEntity->isNew()) {
                $localizedEntity->setAttributes((string)$this->utilEncodingService->encodeJson($this->parseAttributes($row[$attributesKey] ?? '')));
            }

            $this->persist($localizedEntity);
        }
    }

    /**
     * @param array<int> $productIds
     */
    protected function addPublishEvents(array $productIds, ImportStepResponseTransfer $response): void
    {
        foreach (array_unique($productIds) as $idProduct) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_CONCRETE_PUBLISH)->setEntityId($idProduct),
            );
        }
    }
}
