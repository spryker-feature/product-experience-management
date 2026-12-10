<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Category;

use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepErrorTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;

abstract class AbstractCategoryImportStep implements ImportStepInterface, CacheResettableImportStepInterface
{
    protected CategoryReaderInterface $categoryReader;

    protected CategoryRowReaderInterface $categoryRowReader;

    /**
     * @var array<string, int>|null
     */
    protected static ?array $localeIdsIndexedByLocaleCodeCache = null;

    /**
     * @var array<string, int>|null
     */
    protected static ?array $storeIdsIndexedByNameCache = null;

    /**
     * @var array<int, string>|null
     */
    protected static ?array $storeNamesIndexedByIdCache = null;

    /**
     * @var array<string, int>|null
     */
    protected static ?array $templateIdsIndexedByNameCache = null;

    /**
     * {@inheritDoc}
     */
    public function resetCache(): void
    {
        static::$localeIdsIndexedByLocaleCodeCache = null;
        static::$storeIdsIndexedByNameCache = null;
        static::$storeNamesIndexedByIdCache = null;
        static::$templateIdsIndexedByNameCache = null;
    }

    /**
     * @return array<string, int>
     */
    protected function getLocaleIdsIndexedByLocaleCode(): array
    {
        if (static::$localeIdsIndexedByLocaleCodeCache === null) {
            static::$localeIdsIndexedByLocaleCodeCache = $this->categoryReader->getLocaleIdsIndexedByLocaleCode();
        }

        return static::$localeIdsIndexedByLocaleCodeCache;
    }

    /**
     * @return array<string, int>
     */
    protected function getStoreIdsIndexedByName(): array
    {
        if (static::$storeIdsIndexedByNameCache === null) {
            static::$storeIdsIndexedByNameCache = $this->categoryReader->getStoreIdsIndexedByName();
        }

        return static::$storeIdsIndexedByNameCache;
    }

    /**
     * @return array<int, string>
     */
    protected function getStoreNamesIndexedById(): array
    {
        if (static::$storeNamesIndexedByIdCache === null) {
            static::$storeNamesIndexedByIdCache = array_flip($this->getStoreIdsIndexedByName());
        }

        return static::$storeNamesIndexedByIdCache;
    }

    /**
     * @return array<string, int>
     */
    protected function getCategoryTemplateIdsIndexedByName(): array
    {
        if (static::$templateIdsIndexedByNameCache === null) {
            static::$templateIdsIndexedByNameCache = $this->categoryReader->getCategoryTemplateIdsIndexedByName();
        }

        return static::$templateIdsIndexedByNameCache;
    }

    protected function addValidationErrors(
        ImportStepResponseTransfer $importStepResponseTransfer,
        ImportRowValidationCollectionTransfer $importRowValidationCollectionTransfer,
    ): void {
        $importStepResponseTransfer->setIsSuccessful(false);

        foreach ($importRowValidationCollectionTransfer->getErrors() as $importStepErrorTransfer) {
            $importStepResponseTransfer->addError($importStepErrorTransfer);
        }
    }

    /**
     * @param array<string> $errorMessages
     */
    protected function createImportRowValidationCollection(int $rowNumber, array $errorMessages): ImportRowValidationCollectionTransfer
    {
        $importRowValidationCollectionTransfer = (new ImportRowValidationCollectionTransfer())->setIsSuccessful($errorMessages === []);

        foreach ($errorMessages as $errorMessage) {
            $importRowValidationCollectionTransfer->addError((new ImportStepErrorTransfer())->setCsvRowNumber($rowNumber)->setErrorMessage($errorMessage));
        }

        return $importRowValidationCollectionTransfer;
    }
}
