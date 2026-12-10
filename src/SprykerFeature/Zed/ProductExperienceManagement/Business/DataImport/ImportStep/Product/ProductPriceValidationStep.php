<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationOptionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;
use Spryker\Zed\Store\Business\StoreFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\PriceFormat\PriceAmountFormatterInterface;

class ProductPriceValidationStep extends AbstractProductImportStep implements ConfigurableDataExchangeStepInterface
{
    protected const string PRICE_COLUMN_KEY_STORE = 'store';

    protected const string PRICE_COLUMN_KEY_CURRENCY = 'currency';

    protected const string PRICE_COLUMN_KEY_AMOUNT = 'amount';

    protected const string ERROR_MESSAGE_UNKNOWN_STORE = 'The value \'%s\' in price column is not valid because the store does not exist. Expected: an existing store name.';

    protected const string ERROR_MESSAGE_UNKNOWN_CURRENCY = 'The value \'%s\' in price column is not valid because the currency does not exist. Expected: an existing currency code.';

    protected const string ERROR_MESSAGE_PRICE_FORMAT_MISMATCH = 'The \'%s\' value \'%s\' is not valid. Prices should be provided %s format.';

    protected const string PRICE_FORMAT_NAME_FORMAT = '%s (%s)';

    protected const string OPTION_DESCRIPTION_PREFIX = 'e.g. ';

    protected const string STEP_NAME = 'Prices';

    protected const string STEP_DESCRIPTION = 'How prices are written in the CSV files this job receives.';

    protected const string CONFIGURATION_NAME = 'Price format';

    protected const array OPTION_LABELS = [
        ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT => 'Decimal point',
        ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA => 'Decimal comma',
        ProductExperienceManagementConfig::PRICE_FORMAT_CENTS => 'Cents, no separator',
    ];

    protected const array OPTION_EXAMPLES = [
        ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT => '1250.50',
        ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA => '1250,50',
        ProductExperienceManagementConfig::PRICE_FORMAT_CENTS => '125050',
    ];

    public function __construct(
        protected PriceAmountFormatterInterface $priceAmountFormatter,
        protected StoreFacadeInterface $storeFacade,
        protected CurrencyFacadeInterface $currencyFacade,
    ) {
    }

    public function getStepConfiguration(): DataExchangeStepConfigurationCollectionTransfer
    {
        $dataExchangeStepConfigurationTransfer = (new DataExchangeStepConfigurationTransfer())
            ->setConfigurationKey(ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY)
            ->setConfigurationName(static::CONFIGURATION_NAME)
            ->setConfigurationType(ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_RADIO)
            ->setIsConfigurationRequired(true)
            ->setDefaultConfigurationOption($this->createOption(ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT));

        foreach (array_keys(static::OPTION_LABELS) as $priceFormat) {
            $dataExchangeStepConfigurationTransfer->addConfigurationOption($this->createOption($priceFormat));
        }

        return (new DataExchangeStepConfigurationCollectionTransfer())
            ->setStepKey(ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY)
            ->setStepName(static::STEP_NAME)
            ->setStepDescription(static::STEP_DESCRIPTION)
            ->addConfiguration($dataExchangeStepConfigurationTransfer);
    }

    protected function createOption(string $priceFormat): DataExchangeStepConfigurationOptionTransfer
    {
        return (new DataExchangeStepConfigurationOptionTransfer())
            ->setValue($priceFormat)
            ->setLabel(static::OPTION_LABELS[$priceFormat])
            ->setDescription(static::OPTION_DESCRIPTION_PREFIX . static::OPTION_EXAMPLES[$priceFormat]);
    }

    /**
     * {@inheritDoc}
     */
    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        /** @var array<int, array<string, string>> $rows */
        $rows = $importStepRequestTransfer->getRows();
        $priceFormat = $this->priceAmountFormatter->resolvePriceFormat(
            $importStepRequestTransfer->getImportJobConfiguration()[ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY][ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY] ?? null,
        );
        $importStepResponseTransfer = (new ImportStepResponseTransfer())->setIsSuccessful(true);

        foreach ($rows as $rowNumber => $row) {
            $errorMessages = $this->collectErrorMessages($row, $priceFormat, $importStepRequestTransfer->getPropertyNamesInFile());

            if ($errorMessages === []) {
                continue;
            }

            $importStepResponseTransfer->setIsSuccessful(false);

            foreach ($errorMessages as $errorMessage) {
                $importStepResponseTransfer->addError($this->createImportStepError($rowNumber, $errorMessage));
            }

            unset($rows[$rowNumber]);
        }

        $importStepRequestTransfer->setRows($rows);

        return $importStepResponseTransfer;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, string> $propertyNamesInFile
     *
     * @return array<string>
     */
    protected function collectErrorMessages(array $row, string $priceFormat, array $propertyNamesInFile): array
    {
        $errorMessages = [];

        foreach ($this->findFilledPriceColumns($row) as $header => $priceColumn) {
            $errorMessages[] = $this->findUnknownStoreErrorMessage($priceColumn[static::PRICE_COLUMN_KEY_STORE]);
            $errorMessages[] = $this->findUnknownCurrencyErrorMessage($priceColumn[static::PRICE_COLUMN_KEY_CURRENCY]);
            $errorMessages[] = $this->findPriceFormatErrorMessage($priceColumn[static::PRICE_COLUMN_KEY_AMOUNT], $priceColumn[static::PRICE_COLUMN_KEY_CURRENCY], $priceFormat, $propertyNamesInFile[$header] ?? $header);
        }

        return array_values(array_unique(array_filter($errorMessages)));
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, array<string, string>>
     */
    protected function findFilledPriceColumns(array $row): array
    {
        $priceColumns = [];

        foreach ($row as $header => $value) {
            $amount = trim($value);

            if ($amount === '' || preg_match(static::PRICE_COLUMN_PATTERN, $header, $matches) !== 1) {
                continue;
            }

            $priceColumns[$header] = [
                static::PRICE_COLUMN_KEY_STORE => strtoupper($matches[2]),
                static::PRICE_COLUMN_KEY_CURRENCY => strtoupper($matches[3]),
                static::PRICE_COLUMN_KEY_AMOUNT => $amount,
            ];
        }

        return $priceColumns;
    }

    protected function findUnknownStoreErrorMessage(string $storeName): ?string
    {
        if ($this->storeFacade->findStoreByName($storeName) !== null) {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_UNKNOWN_STORE, $storeName);
    }

    protected function findUnknownCurrencyErrorMessage(string $currencyCode): ?string
    {
        if ($this->currencyFacade->findCurrencyByIsoCode($currencyCode) !== null) {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_UNKNOWN_CURRENCY, $currencyCode);
    }

    protected function findPriceFormatErrorMessage(string $amount, string $currencyCode, string $priceFormat, string $propertyNameInFile): ?string
    {
        $fractionDigits = $this->currencyFacade->findCurrencyByIsoCode($currencyCode)?->getFractionDigits();

        if ($fractionDigits === null || $this->priceAmountFormatter->isValid($amount, $priceFormat, $fractionDigits)) {
            return null;
        }

        return sprintf(
            static::ERROR_MESSAGE_PRICE_FORMAT_MISMATCH,
            $propertyNameInFile,
            $amount,
            isset(static::OPTION_LABELS[$priceFormat])
                ? sprintf(static::PRICE_FORMAT_NAME_FORMAT, static::OPTION_LABELS[$priceFormat], static::OPTION_EXAMPLES[$priceFormat])
                : $priceFormat,
        );
    }
}
