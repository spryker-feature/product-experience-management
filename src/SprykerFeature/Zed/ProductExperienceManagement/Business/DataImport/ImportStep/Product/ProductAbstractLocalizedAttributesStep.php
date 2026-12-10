<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Product\Persistence\SpyProductAbstractLocalizedAttributesQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class ProductAbstractLocalizedAttributesStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    public function __construct(
        protected UtilEncodingServiceInterface $utilEncodingService,
    ) {
    }

    /**
     * @var array<string, int|null>
     */
    protected static array $productAbstractIdCache = [];

    /**
     * @var array<string, int|null>
     */
    protected static array $localeCache = [];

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
        $response = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        foreach ($rows as $row) {
            if (!$this->isAbstractRow($row, $this->isSimpleProductImport($importStepRequestTransfer))) {
                continue;
            }

            $abstractSku = $this->getAbstractSku($row);
            $idProductAbstract = $this->findProductAbstractId($abstractSku);

            if ($idProductAbstract === null) {
                continue;
            }

            $this->upsertLocalizedAttributes($idProductAbstract, $row);
        }

        $this->commit();

        return $response;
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
     * @param array<string, string> $row
     */
    protected function upsertLocalizedAttributes(int $idProductAbstract, array $row): void
    {
        $localeColumns = $this->extractLocaleColumns($row, 'name');

        foreach ($localeColumns as $localeCode => $name) {
            if (!array_key_exists($localeCode, static::$localeCache)) {
                static::$localeCache[$localeCode] = $this->findLocaleIdByLocaleCode($localeCode);
            }

            $idLocale = static::$localeCache[$localeCode];

            if ($idLocale === null) {
                continue;
            }

            $localizedEntity = SpyProductAbstractLocalizedAttributesQuery::create()
                ->filterByFkProductAbstract($idProductAbstract)
                ->filterByFkLocale($idLocale)
                ->findOneOrCreate();

            $localizedEntity->setFkProductAbstract($idProductAbstract);
            $localizedEntity->setFkLocale($idLocale);
            $localizedEntity->setName($name);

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
     * Extracts locale-specific values from system property columns like "name.en_us", "name.de_de".
     *
     * @param array<string, string> $row
     *
     * @return array<string, string> locale code (e.g. en_us) => value
     */
    protected function extractLocaleColumns(array $row, string $columnPrefix): array
    {
        $result = [];
        $pattern = sprintf('/^%s\.([a-z]{2}_[a-z]{2})$/', preg_quote($columnPrefix, '/'));

        foreach ($row as $header => $value) {
            if (!preg_match($pattern, $header, $matches)) {
                continue;
            }

            $result[$matches[1]] = $value;
        }

        return $result;
    }
}
