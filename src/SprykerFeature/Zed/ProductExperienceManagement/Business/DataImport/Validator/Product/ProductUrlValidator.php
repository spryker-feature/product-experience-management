<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product;

use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Orm\Zed\Locale\Persistence\SpyLocaleQuery;
use Orm\Zed\Product\Persistence\Map\SpyProductAbstractTableMap;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Orm\Zed\Url\Persistence\Map\SpyUrlTableMap;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\AbstractProductImportStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductUrlValidator implements ProductRowValidatorInterface
{
    protected const string CLAIMED_URL_KEY_OWNER_KEY = 'ownerKey';

    protected const string CLAIMED_URL_KEY_ABSTRACT_SKU = 'abstractSku';

    protected const string CLAIMED_URL_KEY_ROW_NUMBER = 'rowNumber';

    protected const string ERROR_MESSAGE_URL_ALREADY_USED = 'Value \'%s\' in \'%s\' already exists. Provide a unique value and retry.';

    protected const string ERROR_MESSAGE_URL_REPEATED_IN_ROW = 'The URL \'%s\' in column \'%s\' is the same as in column \'%s\'. Each locale needs its own URL.';

    protected const string ERROR_MESSAGE_URL_USED_IN_EARLIER_ROW = 'Value \'%s\' in \'%s\' is already used for \'%s\' in row %d. Provide a unique value.';

    protected const string COLUMN_URL_FORMAT = 'url.%s';

    protected const string URL_OWNER_KEY_FORMAT = '%s:%d';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $propertyNamesInFile = $importStepRequestTransfer->getPropertyNamesInFile();
        $rows = $this->getAbstractRowsWithSku($importStepRequestTransfer);
        $localeIdsIndexedByLowerCaseLocaleName = $this->getLocaleIdsIndexedByLowerCaseLocaleName();
        $rowUrlsIndexedByRowNumber = array_map(fn (array $row): array => $this->getRowUrlsIndexedByLocaleCode($row, $localeIdsIndexedByLowerCaseLocaleName), $rows);
        $storedUrlOwnerKeysIndexedByUrl = $this->getStoredUrlOwnerKeysIndexedByUrl($rowUrlsIndexedByRowNumber);
        $productAbstractIdsIndexedByLowerCaseSku = $this->getProductAbstractIdsIndexedByLowerCaseSku($rows);
        $claimedUrlsIndexedByUrl = [];
        $errorMessagesIndexedByRowNumber = [];

        foreach ($rows as $rowNumber => $row) {
            $abstractSku = $this->productRowReader->getAbstractSku($row);
            $rowUrls = $rowUrlsIndexedByRowNumber[$rowNumber];
            $errorMessages = array_merge($this->findEmptyUrlErrors($row, $propertyNamesInFile), $this->findUrlRepeatedInRowErrors($rowUrls, $propertyNamesInFile));
            $errorMessages = $errorMessages ?: $this->findUrlClaimedByEarlierRowErrors($rowUrls, $abstractSku, $claimedUrlsIndexedByUrl, $propertyNamesInFile);
            $errorMessages = $errorMessages ?: $this->findUrlStoredForAnotherOwnerErrors(
                $rowUrls,
                $productAbstractIdsIndexedByLowerCaseSku[mb_strtolower($abstractSku)] ?? null,
                $storedUrlOwnerKeysIndexedByUrl,
                $propertyNamesInFile,
            );

            if ($errorMessages !== []) {
                $errorMessagesIndexedByRowNumber[$rowNumber] = $errorMessages;

                continue;
            }

            foreach ($rowUrls as $rowUrl) {
                $claimedUrlsIndexedByUrl[mb_strtolower($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL])] = [static::CLAIMED_URL_KEY_OWNER_KEY => $this->buildUrlOwnerKey(mb_strtolower($abstractSku), $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE]), static::CLAIMED_URL_KEY_ABSTRACT_SKU => $abstractSku, static::CLAIMED_URL_KEY_ROW_NUMBER => $rowNumber];
            }
        }

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findEmptyUrlErrors(array $row, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($this->productRowReader->getUrlsIndexedByLocaleCode($row) as $localeCode => $url) {
            if ($url === '') {
                $errorMessages[] = sprintf(AbstractProductImportStep::ERROR_MESSAGE_VALUE_MISSING, $this->getUrlFieldName($localeCode, $propertyNamesInFile));
            }
        }

        return $errorMessages;
    }

    /**
     * @param array<string, array{idLocale: int, url: string}> $rowUrls
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findUrlRepeatedInRowErrors(array $rowUrls, array $propertyNamesInFile): array
    {
        $errorMessages = [];
        $firstLocaleCodesIndexedByUrl = [];

        foreach ($rowUrls as $localeCode => $rowUrl) {
            $lowerCaseUrl = mb_strtolower($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL]);

            if (!isset($firstLocaleCodesIndexedByUrl[$lowerCaseUrl])) {
                $firstLocaleCodesIndexedByUrl[$lowerCaseUrl] = $localeCode;

                continue;
            }

            $errorMessages[] = sprintf(
                static::ERROR_MESSAGE_URL_REPEATED_IN_ROW,
                $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL],
                $this->getUrlFieldName($localeCode, $propertyNamesInFile),
                $this->getUrlFieldName($firstLocaleCodesIndexedByUrl[$lowerCaseUrl], $propertyNamesInFile),
            );
        }

        return $errorMessages;
    }

    /**
     * @param array<string, array{idLocale: int, url: string}> $rowUrls
     * @param array<string, array<string, string|int>> $claimedUrlsIndexedByUrl
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findUrlClaimedByEarlierRowErrors(array $rowUrls, string $abstractSku, array $claimedUrlsIndexedByUrl, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($rowUrls as $localeCode => $rowUrl) {
            $claimedUrl = $claimedUrlsIndexedByUrl[mb_strtolower($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL])] ?? null;

            if ($claimedUrl === null || $claimedUrl[static::CLAIMED_URL_KEY_OWNER_KEY] === $this->buildUrlOwnerKey(mb_strtolower($abstractSku), $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE])) {
                continue;
            }

            $errorMessages[] = sprintf(
                static::ERROR_MESSAGE_URL_USED_IN_EARLIER_ROW,
                $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL],
                $this->getUrlFieldName($localeCode, $propertyNamesInFile),
                $claimedUrl[static::CLAIMED_URL_KEY_ABSTRACT_SKU],
                $claimedUrl[static::CLAIMED_URL_KEY_ROW_NUMBER],
            );
        }

        return $errorMessages;
    }

    /**
     * @param array<string, array{idLocale: int, url: string}> $rowUrls
     * @param array<string, string> $storedUrlOwnerKeysIndexedByUrl
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function findUrlStoredForAnotherOwnerErrors(
        array $rowUrls,
        ?int $idProductAbstract,
        array $storedUrlOwnerKeysIndexedByUrl,
        array $propertyNamesInFile
    ): array {
        $errorMessages = [];

        foreach ($rowUrls as $localeCode => $rowUrl) {
            $storedUrlOwnerKey = $storedUrlOwnerKeysIndexedByUrl[mb_strtolower($rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL])] ?? null;

            if ($storedUrlOwnerKey === null || ($idProductAbstract !== null && $storedUrlOwnerKey === $this->buildUrlOwnerKey((string)$idProductAbstract, $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE]))) {
                continue;
            }

            $errorMessages[] = sprintf(static::ERROR_MESSAGE_URL_ALREADY_USED, $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL], $this->getUrlFieldName($localeCode, $propertyNamesInFile));
        }

        return $errorMessages;
    }

    /**
     * @return array<int, array<string, string>>
     */
    protected function getAbstractRowsWithSku(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $isSimpleProductImport = $this->productRowReader->isSimpleProductImport($importStepRequestTransfer);

        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();

        return array_filter(
            $rows,
            fn (array $row): bool => $this->productRowReader->isAbstractRow($row, $isSimpleProductImport) && $this->productRowReader->getAbstractSku($row) !== '',
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $localeIdsIndexedByLowerCaseLocaleName
     *
     * @return array<string, array{idLocale: int, url: string}>
     */
    protected function getRowUrlsIndexedByLocaleCode(array $row, array $localeIdsIndexedByLowerCaseLocaleName): array
    {
        $rowUrlsIndexedByLocaleCode = [];

        foreach ($this->productRowReader->getUrlsIndexedByLocaleCode($row) as $localeCode => $url) {
            $idLocale = $localeIdsIndexedByLowerCaseLocaleName[strtolower($localeCode)] ?? null;

            if ($url !== '' && $idLocale !== null) {
                $rowUrlsIndexedByLocaleCode[$localeCode] = [ProductRowReaderInterface::ROW_URL_KEY_ID_LOCALE => $idLocale, ProductRowReaderInterface::ROW_URL_KEY_URL => $url];
            }
        }

        return $rowUrlsIndexedByLocaleCode;
    }

    /**
     * @param array<int, array<string, array{idLocale: int, url: string}>> $rowUrlsIndexedByRowNumber
     *
     * @return array<string, string>
     */
    protected function getStoredUrlOwnerKeysIndexedByUrl(array $rowUrlsIndexedByRowNumber): array
    {
        $urls = [];

        foreach ($rowUrlsIndexedByRowNumber as $rowUrls) {
            foreach ($rowUrls as $rowUrl) {
                $urls[$rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL]] = $rowUrl[ProductRowReaderInterface::ROW_URL_KEY_URL];
            }
        }

        if ($urls === []) {
            return [];
        }

        $storedUrlOwnerKeysIndexedByUrl = [];
        $storedUrls = SpyUrlQuery::create()
            ->filterByUrl_In(array_values($urls))
            ->select([SpyUrlTableMap::COL_URL, SpyUrlTableMap::COL_FK_RESOURCE_PRODUCT_ABSTRACT, SpyUrlTableMap::COL_FK_LOCALE])
            ->find();

        foreach ($storedUrls as $storedUrl) {
            $storedUrlOwnerKeysIndexedByUrl[mb_strtolower($storedUrl[SpyUrlTableMap::COL_URL])] = $this->buildUrlOwnerKey(
                (string)(int)$storedUrl[SpyUrlTableMap::COL_FK_RESOURCE_PRODUCT_ABSTRACT],
                (int)$storedUrl[SpyUrlTableMap::COL_FK_LOCALE],
            );
        }

        return $storedUrlOwnerKeysIndexedByUrl;
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<string, int>
     */
    protected function getProductAbstractIdsIndexedByLowerCaseSku(array $rows): array
    {
        $abstractSkus = array_values(array_unique(array_map($this->productRowReader->getAbstractSku(...), $rows)));

        if ($abstractSkus === []) {
            return [];
        }

        $productAbstractIdsIndexedByLowerCaseSku = [];
        $productAbstracts = SpyProductAbstractQuery::create()
            ->filterBySku_In($abstractSkus)
            ->select([SpyProductAbstractTableMap::COL_SKU, SpyProductAbstractTableMap::COL_ID_PRODUCT_ABSTRACT])
            ->find();

        foreach ($productAbstracts as $productAbstract) {
            $productAbstractIdsIndexedByLowerCaseSku[mb_strtolower((string)$productAbstract[SpyProductAbstractTableMap::COL_SKU])] = (int)$productAbstract[SpyProductAbstractTableMap::COL_ID_PRODUCT_ABSTRACT];
        }

        return $productAbstractIdsIndexedByLowerCaseSku;
    }

    /**
     * @return array<string, int>
     */
    protected function getLocaleIdsIndexedByLowerCaseLocaleName(): array
    {
        $localeIdsIndexedByLowerCaseLocaleName = [];
        $locales = SpyLocaleQuery::create()
            ->select([SpyLocaleTableMap::COL_LOCALE_NAME, SpyLocaleTableMap::COL_ID_LOCALE])
            ->find();

        foreach ($locales as $locale) {
            $localeIdsIndexedByLowerCaseLocaleName[strtolower((string)$locale[SpyLocaleTableMap::COL_LOCALE_NAME])] = (int)$locale[SpyLocaleTableMap::COL_ID_LOCALE];
        }

        return $localeIdsIndexedByLowerCaseLocaleName;
    }

    protected function buildUrlOwnerKey(string $owner, int $idLocale): string
    {
        return sprintf(static::URL_OWNER_KEY_FORMAT, $owner, $idLocale);
    }

    /**
     * @param array<string, string> $propertyNamesInFile
     */
    protected function getUrlFieldName(string $localeCode, array $propertyNamesInFile): string
    {
        return $this->productRowReader->getFieldName(sprintf(static::COLUMN_URL_FORMAT, $localeCode), $propertyNamesInFile);
    }
}
