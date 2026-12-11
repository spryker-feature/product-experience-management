<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\ImportPublishEventTransfer;
use Generated\Shared\Transfer\ImportStepErrorTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Orm\Zed\Locale\Persistence\SpyLocaleQuery;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

/**
 * @SuppressWarnings("PHPMD.NumberOfChildren")
 */
abstract class AbstractProductImportStep implements ImportStepInterface, CacheResettableImportStepInterface
{
    public const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    public const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    public const string COLUMN_PRODUCT_STATUS = 'product_status';

    public const string COLUMN_APPROVAL_STATUS = 'approval_status';

    public const string COLUMN_TAX_SET_NAME = 'tax_set_name';

    public const string COLUMN_STORES = 'stores';

    public const string COLUMN_SHIPMENT_TYPES = 'shipment_types';

    public const string COLUMN_PRODUCT_CLASSES = 'product_classes';

    public const string COLUMN_CATEGORIES = 'categories';

    public const string COLUMN_MERCHANT = 'merchant';

    public const string ATTRIBUTE_PAIR_SEPARATOR = ';';

    public const string ATTRIBUTE_KEY_VALUE_SEPARATOR = '=';

    public const string ATTRIBUTE_COLUMN_PATTERN = '/^attributes\.[a-z]{2}_[a-z]{2}$/';

    public const string ERROR_MESSAGE_VALUE_MISSING = 'Column \'%s\' has no value for this row. This column cannot be empty, provide a value and try again.';

    protected const string PRICE_COLUMN_PATTERN = '/^price\.(\w+)\.(\w+)\.(\w+)\.(net|gross)$/';

    protected function createImportStepError(int $csvRowNumber, string $errorMessage): ImportStepErrorTransfer
    {
        return (new ImportStepErrorTransfer())
            ->setCsvRowNumber($csvRowNumber)
            ->setErrorMessage($errorMessage);
    }

    protected function createImportPublishEvent(string $eventName, int $entityId): ImportPublishEventTransfer
    {
        return (new ImportPublishEventTransfer())
            ->setEventName($eventName)
            ->setEntityId($entityId);
    }

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
    }

    /**
     * @param array<string, string> $row
     */
    protected function isConcreteRow(array $row): bool
    {
        return trim($row[static::COLUMN_CONCRETE_SKU] ?? '') !== '';
    }

    protected function findLocaleIdByLocaleCode(string $localeCode): ?int
    {
        /** @var string|int|null $idLocale */
        $idLocale = SpyLocaleQuery::create()
            ->select(SpyLocaleTableMap::COL_ID_LOCALE)
            ->where(sprintf('LOWER(%s) = ?', SpyLocaleTableMap::COL_LOCALE_NAME), strtolower($localeCode))
            ->findOne();

        return $idLocale === null ? null : (int)$idLocale;
    }

    protected function isSimpleProductImport(ImportStepRequestTransfer $importStepRequestTransfer): bool
    {
        return $importStepRequestTransfer->getImportTypeOrFail() === ProductExperienceManagementConfig::IMPORT_TYPE_SIMPLE_PRODUCT_CSV;
    }

    /**
     * @param array<string, string> $row
     */
    protected function isAbstractRow(array $row, bool $isSimpleProductImport): bool
    {
        return $isSimpleProductImport || !$this->isConcreteRow($row);
    }

    /**
     * @param array<string, string> $row
     */
    protected function getAbstractSku(array $row): string
    {
        return trim($row[static::COLUMN_ABSTRACT_SKU] ?? '');
    }

    /**
     * @param array<string, string> $row
     */
    protected function getConcreteSku(array $row): string
    {
        return trim($row[static::COLUMN_CONCRETE_SKU] ?? '');
    }

    /**
     * @param array<string, string> $row
     */
    protected function getProductStatus(array $row): string
    {
        return strtolower(trim($row[static::COLUMN_PRODUCT_STATUS] ?? ''));
    }

    /**
     * @param array<string, string> $row
     */
    protected function getApprovalStatus(array $row): string
    {
        return strtolower(trim($row[static::COLUMN_APPROVAL_STATUS] ?? ''));
    }

    /**
     * @return array<string, string>
     */
    protected function parseAttributes(string $attributeString): array
    {
        $attributes = [];

        if ($attributeString === '') {
            return $attributes;
        }

        $pairSeparator = static::ATTRIBUTE_PAIR_SEPARATOR;
        $keyValueSeparator = static::ATTRIBUTE_KEY_VALUE_SEPARATOR;
        assert($pairSeparator !== '');
        assert($keyValueSeparator !== '');

        foreach (explode($pairSeparator, $attributeString) as $pair) {
            $pair = trim($pair);

            if ($pair === '' || !str_contains($pair, $keyValueSeparator)) {
                continue;
            }

            [$key, $value] = explode($keyValueSeparator, $pair, 2);
            $key = trim($key);
            $value = trim($value);

            if ($key !== '') {
                  $attributes[$key] = str_starts_with($value, '[') ? (json_decode($value, true) ?? $value) : $value;
            }
        }

        return $attributes;
    }
}
