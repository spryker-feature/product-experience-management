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
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\LocalizedAttributesTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractLocalizedAttributesTableMap;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractTableMap;
use Orm\Zed\Product\Persistence\SpyProductAbstractLocalizedAttributesQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;
use Spryker\Zed\Url\Dependency\UrlEvents;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductUrlStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    /**
     * @var array<string, int|null>
     */
    protected static array $productAbstractIdCache = [];

    /**
     * @var array<string, int|null>
     */
    protected static array $localeCache = [];

    public function __construct(
        protected ProductFacadeInterface $productFacade,
        protected ProductRowReaderInterface $productRowReader,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$productAbstractIdCache = [];
        static::$localeCache = [];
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
        $processedProductAbstractIds = [];

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $isSimpleProductImport)) {
                continue;
            }

            $idProductAbstract = $this->findProductAbstractId($this->getAbstractSku($row));

            if ($idProductAbstract === null) {
                continue;
            }

            $processedProductAbstractIds[] = $this->createOrUpdateUrl($this->getRowUrlsByLocaleCode($row), $idProductAbstract);
        }

        $this->commit();
        $this->generateMissingUrls($processedProductAbstractIds);
        $this->addPublishEvents($processedProductAbstractIds, $response);

        return $response;
    }

    /**
     * @param array<int|null> $productAbstractIds
     */
    protected function generateMissingUrls(array $productAbstractIds): void
    {
        $productAbstractIdsWithoutUrl = $this->findProductAbstractIdsWithoutUrl(
            array_values(array_unique(array_filter($productAbstractIds))),
        );

        if ($productAbstractIdsWithoutUrl === []) {
            return;
        }

        $this->productFacade->updateProductsUrl($this->buildProductAbstractTransfers($productAbstractIdsWithoutUrl));
    }

    /**
     * @param array<int> $productAbstractIds
     *
     * @return array<int>
     */
    protected function findProductAbstractIdsWithoutUrl(array $productAbstractIds): array
    {
        if ($productAbstractIds === []) {
            return [];
        }

        $productAbstractIdsWithUrl = SpyUrlQuery::create()
            ->filterByFkResourceProductAbstract_In($productAbstractIds)
            ->select(['FkResourceProductAbstract'])
            ->find()
            ->getData();

        return array_values(array_diff($productAbstractIds, array_map('intval', $productAbstractIdsWithUrl)));
    }

    /**
     * @param array<int> $productAbstractIds
     *
     * @return array<\Generated\Shared\Transfer\ProductAbstractTransfer>
     */
    protected function buildProductAbstractTransfers(array $productAbstractIds): array
    {
        $abstractSkusByIdProductAbstract = array_flip(array_filter(static::$productAbstractIdCache));
        $productAbstractTransfers = [];

        foreach ($productAbstractIds as $idProductAbstract) {
            $productAbstractTransfers[$idProductAbstract] = (new ProductAbstractTransfer())
                ->setIdProductAbstract($idProductAbstract)
                ->setSku($abstractSkusByIdProductAbstract[$idProductAbstract] ?? null);
        }

        $localizedAttributes = SpyProductAbstractLocalizedAttributesQuery::create()
            ->filterByFkProductAbstract_In($productAbstractIds)
            ->select([
                SpyProductAbstractLocalizedAttributesTableMap::COL_FK_PRODUCT_ABSTRACT,
                SpyProductAbstractLocalizedAttributesTableMap::COL_FK_LOCALE,
                SpyProductAbstractLocalizedAttributesTableMap::COL_NAME,
            ])
            ->find();

        foreach ($localizedAttributes as $localizedAttribute) {
            $productAbstractTransfers[(int)$localizedAttribute[SpyProductAbstractLocalizedAttributesTableMap::COL_FK_PRODUCT_ABSTRACT]]->addLocalizedAttributes(
                (new LocalizedAttributesTransfer())
                    ->setName($localizedAttribute[SpyProductAbstractLocalizedAttributesTableMap::COL_NAME])
                    ->setLocale((new LocaleTransfer())->setIdLocale((int)$localizedAttribute[SpyProductAbstractLocalizedAttributesTableMap::COL_FK_LOCALE])),
            );
        }

        return array_values($productAbstractTransfers);
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array{idLocale: int, url: string}>
     */
    protected function getRowUrlsByLocaleCode(array $row): array
    {
        $rowUrlsByLocaleCode = [];

        foreach ($this->productRowReader->getUrlsIndexedByLocaleCode($row) as $localeCode => $urlValue) {
            $idLocale = $this->findLocaleId($localeCode);

            if ($urlValue === '' || $idLocale === null) {
                continue;
            }

            $rowUrlsByLocaleCode[$localeCode] = [ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE => $idLocale, ProductRowReaderInterface::ROW_URL_KEY_URL => $urlValue];
        }

        return $rowUrlsByLocaleCode;
    }

    protected function findProductAbstractId(string $abstractSku): ?int
    {
        if (!array_key_exists($abstractSku, static::$productAbstractIdCache)) {
            /** @var string|int|null $idProductAbstract */
            $idProductAbstract = SpyProductAbstractQuery::create()
                ->filterBySku($abstractSku)
                ->select([SpyProductAbstractTableMap::COL_ID_PRODUCT_ABSTRACT])
                ->findOne();

            static::$productAbstractIdCache[$abstractSku] = $idProductAbstract === null ? null : (int)$idProductAbstract;
        }

        return static::$productAbstractIdCache[$abstractSku];
    }

    protected function findLocaleId(string $localeCode): ?int
    {
        if (!array_key_exists($localeCode, static::$localeCache)) {
            static::$localeCache[$localeCode] = $this->findLocaleIdByLocaleCode($localeCode);
        }

        return static::$localeCache[$localeCode];
    }

    /**
     * @param array<string, array{idLocale: int, url: string}> $rowUrls
     */
    protected function createOrUpdateUrl(array $rowUrls, int $idProductAbstract): int
    {
        foreach ($rowUrls as $rowUrl) {
            $urlEntity = SpyUrlQuery::create()
                ->filterByFkResourceProductAbstract($idProductAbstract)
                ->filterByFkLocale($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE])
                ->findOneOrCreate();

            $urlEntity->setUrl($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL]);
            $urlEntity->setFkResourceProductAbstract($idProductAbstract);
            $urlEntity->setFkLocale($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE]);

            if ($urlEntity->isNew() || $urlEntity->isModified()) {
                $this->persist($urlEntity);
            }
        }

        return $idProductAbstract;
    }

    /**
     * @param array<int|null> $productAbstractIds
     */
    protected function addPublishEvents(array $productAbstractIds, ImportStepResponseTransfer $response): void
    {
        $uniqueAbstractIds = array_unique(array_filter($productAbstractIds));

        foreach ($uniqueAbstractIds as $idProductAbstract) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(ProductEvents::PRODUCT_ABSTRACT_PUBLISH)->setEntityId($idProductAbstract),
            );
        }

        $urlIds = SpyUrlQuery::create()
            ->filterByFkResourceProductAbstract_In($uniqueAbstractIds)
            ->select(['IdUrl'])
            ->find()
            ->getData();

        foreach ($urlIds as $idUrl) {
            $response->addPublishEvent(
                (new ImportPublishEventTransfer())->setEventName(UrlEvents::URL_PUBLISH)->setEntityId((int)$idUrl),
            );
        }
    }
}
