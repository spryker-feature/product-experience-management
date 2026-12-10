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
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Product\ProductRowReaderInterface;

class ProductImageValidator implements ProductRowValidatorInterface
{
    protected const string ERROR_MESSAGE_LOCALE_NOT_FOUND = 'The locale \'%s\' referenced in image columns does not exist in the system.';

    protected const string ERROR_MESSAGE_IMAGE_URL_NOT_VALID = 'The image URL \'%s\' is not a valid URL.';

    protected const string RELATIVE_IMAGE_URL_PREFIX = '/';

    public function __construct(protected ProductRowReaderInterface $productRowReader)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function validateRows(ImportStepRequestTransfer $importStepRequestTransfer): array
    {
        $localeNamesIndexedByLowerCaseName = $this->getLocaleNamesIndexedByLowerCaseName();
        $errorMessagesIndexedByRowNumber = [];

        foreach ($importStepRequestTransfer->getRows() as $rowNumber => $row) {
            foreach ($this->productRowReader->getImageGroups($row) as $localeKey => $imageEntries) {
                $errorMessages = $this->findImageGroupErrors((string)$localeKey, $imageEntries, $localeNamesIndexedByLowerCaseName);

                if ($errorMessages !== []) {
                    $errorMessagesIndexedByRowNumber[$rowNumber] = array_merge($errorMessagesIndexedByRowNumber[$rowNumber] ?? [], $errorMessages);
                }
            }
        }

        return $errorMessagesIndexedByRowNumber;
    }

    /**
     * @param array<array{urlSmall: string, urlLarge: string, sortOrder: int}> $imageEntries
     * @param array<string, string> $localeNamesIndexedByLowerCaseName
     *
     * @return array<string>
     */
    protected function findImageGroupErrors(string $localeKey, array $imageEntries, array $localeNamesIndexedByLowerCaseName): array
    {
        $errorMessages = [];

        if (!$this->productRowReader->isDefaultImageLocale($localeKey) && !isset($localeNamesIndexedByLowerCaseName[strtolower($localeKey)])) {
            $errorMessages[] = sprintf(static::ERROR_MESSAGE_LOCALE_NOT_FOUND, $localeKey);
        }

        foreach ($imageEntries as $imageEntry) {
            foreach ([$imageEntry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_LARGE], $imageEntry[ProductRowReaderInterface::IMAGE_ENTRY_KEY_URL_SMALL]] as $imageUrl) {
                if ($imageUrl !== '' && !$this->isValidImageUrl($imageUrl)) {
                    $errorMessages[] = sprintf(static::ERROR_MESSAGE_IMAGE_URL_NOT_VALID, $imageUrl);
                }
            }
        }

        return $errorMessages;
    }

    protected function isValidImageUrl(string $url): bool
    {
        if (str_starts_with($url, static::RELATIVE_IMAGE_URL_PREFIX)) {
            return true;
        }

        return (bool)filter_var(str_replace(' ', '%20', $url), FILTER_VALIDATE_URL);
    }

    /**
     * @return array<string, string>
     */
    protected function getLocaleNamesIndexedByLowerCaseName(): array
    {
        /** @var array<string> $localeNames */
        $localeNames = SpyLocaleQuery::create()
            ->select([SpyLocaleTableMap::COL_LOCALE_NAME])
            ->find()
            ->getData();

        return array_combine(array_map(strtolower(...), $localeNames), $localeNames);
    }
}
