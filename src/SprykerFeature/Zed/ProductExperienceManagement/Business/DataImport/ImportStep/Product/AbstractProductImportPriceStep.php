<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Orm\Zed\PriceProduct\Persistence\SpyPriceProductQuery;
use Orm\Zed\PriceProduct\Persistence\SpyPriceType;
use Orm\Zed\PriceProduct\Persistence\SpyPriceTypeQuery;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

abstract class AbstractProductImportPriceStep extends AbstractProductImportStep
{
    use ActiveRecordBatchProcessorTrait;

    protected const string PRICE_COLUMN_PATTERN = '/^price\.(\w+)\.(\w+)\.(\w+)\.(net|gross)$/';

    /**
     * @var array<string, \Orm\Zed\PriceProduct\Persistence\SpyPriceType|null>
     */
    protected static array $priceTypeCache = [];

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$priceTypeCache = [];
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string>
     */
    protected function parsePriceTypeNames(array $row): array
    {
        $types = [];

        foreach ($row as $header => $value) {
            if (!preg_match(static::PRICE_COLUMN_PATTERN, $header, $matches)) {
                continue;
            }

            if (trim($value) === '') {
                continue;
            }

            $types[strtoupper($matches[1])] = true;
        }

        return array_keys($types);
    }

    protected function findPriceType(string $priceTypeName): ?SpyPriceType
    {
        if (!array_key_exists($priceTypeName, static::$priceTypeCache)) {
            static::$priceTypeCache[$priceTypeName] = SpyPriceTypeQuery::create()
                ->filterByName($priceTypeName)
                ->findOne();
        }

        return static::$priceTypeCache[$priceTypeName];
    }

    protected function upsertPriceProductEntity(SpyPriceProductQuery $priceProductQuery): void
    {
        $priceProductEntity = $priceProductQuery->findOneOrCreate();

        if ($priceProductEntity->isNew()) {
            $this->persist($priceProductEntity);
        }
    }
}
