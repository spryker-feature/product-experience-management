<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\SimpleProduct;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ShipmentTypeTransfer;
use Generated\Shared\Transfer\StockTransfer;
use Generated\Shared\Transfer\TaxSetTransfer;
use Orm\Zed\Category\Persistence\SpyCategory;
use Orm\Zed\Category\Persistence\SpyCategoryNode;
use Orm\Zed\Category\Persistence\SpyCategoryQuery;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Orm\Zed\Merchant\Persistence\SpyMerchantQuery;
use Orm\Zed\MerchantProduct\Persistence\SpyMerchantProductAbstract;
use Orm\Zed\MerchantProduct\Persistence\SpyMerchantProductAbstractQuery;
use Orm\Zed\PriceProduct\Persistence\SpyPriceProductStoreQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractLocalizedAttributesQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractQuery;
use Orm\Zed\Product\Persistence\SpyProductAbstractStoreQuery;
use Orm\Zed\Product\Persistence\SpyProductLocalizedAttributesQuery;
use Orm\Zed\Product\Persistence\SpyProductQuery;
use Orm\Zed\ProductCategory\Persistence\SpyProductCategoryQuery;
use Orm\Zed\ProductImage\Persistence\SpyProductImageSetQuery;
use Orm\Zed\ShipmentType\Persistence\SpyShipmentTypeQuery;
use Orm\Zed\Stock\Persistence\SpyStockProductQuery;
use Orm\Zed\Stock\Persistence\SpyStockQuery;
use Orm\Zed\Tax\Persistence\SpyTaxSetQuery;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\SimpleProductCsvSchemaPlugin;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * Runs the whole simple product import chain over the two example files that ship with the story.
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group SimpleProduct
 * @group SimpleProductImportFlowTest
 */
class SimpleProductImportFlowTest extends Unit
{
    protected const string POSITIVE_FILE = 'simple-products-example.csv';

    protected const string NEGATIVE_FILE = 'simple-products-negative-example.csv';

    protected const string TAX_SET_NAME = 'Standard Taxes';

    protected const string MERCHANT_REFERENCE_FIRST = 'MER000001';

    protected const string MERCHANT_REFERENCE_SECOND = 'MER000002';

    protected const string WAREHOUSE_NAME = 'Warehouse1';

    protected const string CATEGORY_KEY = 'digital-cameras';

    protected const array SHIPMENT_TYPE_KEYS = ['delivery', 'pickup'];

    protected const string STORE_NAME_DE = 'DE';

    protected const string STORE_NAME_AT = 'AT';

    protected const string LOCALE_EN_US = 'en_US';

    protected const string SKU_NEW = 'simple-001';

    protected const string SKU_NEW_CONCRETE = 'simple-001-1';

    protected const string SKU_UPDATED = 'simple-002';

    protected const string SKU_UPDATED_CONCRETE = 'simple-002-legacy-concrete';

    protected const string SKU_SECOND_CONCRETE = 'simple-001-2';

    protected const string SKU_MULTI_CONCRETE = 'simple-multi';

    protected const string SKU_URL_TAKEN = 'simple-url-taken';

    protected const string SKU_URL_TAKEN_CONCRETE = 'simple-url-taken-1';

    protected const string SKU_URL_FREE = 'simple-url-free';

    protected const string SKU_URL_FREE_CONCRETE = 'simple-url-free-1';

    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    protected const string COLUMN_URL_EN_US = 'url.en_us';

    protected const string COLUMN_URL_DE_DE = 'url.de_de';

    protected const string FILE_COLUMN_PRICE_DEFAULT_GROSS = 'Price (Default-DE-EUR-Gross)';

    protected ProductExperienceManagementBusinessTester $tester;

    /**
     * @var array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface>
     */
    protected array $steps;

    protected function _before(): void
    {
        parent::_before();

        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();
        $this->steps = $factory->createSimpleProductImportSteps();

        $this->ensureReferenceData();
    }

    protected function _after(): void
    {
        $this->resetStepCaches();

        parent::_after();
    }

    public function testImportsThePositiveExampleFile(): void
    {
        // Arrange
        $this->haveSimpleProductToUpdate();
        $idTaxSet = $this->findTaxSetId();
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow, $this->describeErrors($errorsByRow));

        $productAbstractEntity = SpyProductAbstractQuery::create()->filterBySku(static::SKU_NEW)->findOne();
        $this->assertNotNull($productAbstractEntity, 'row 2 creates the abstract product');
        $idProductAbstract = $productAbstractEntity->getIdProductAbstract();
        $this->assertSame('approved', $productAbstractEntity->getApprovalStatus());
        $this->assertSame($idTaxSet, $productAbstractEntity->getFkTaxSet());

        $productConcreteEntity = SpyProductQuery::create()->filterBySku(static::SKU_NEW_CONCRETE)->findOne();
        $this->assertNotNull($productConcreteEntity, 'row 2 creates the concrete product');
        $idProduct = $productConcreteEntity->getIdProduct();
        $this->assertSame($idProductAbstract, $productConcreteEntity->getFkProductAbstract());
        $this->assertTrue($productConcreteEntity->getIsActive());

        $this->assertSame('Steel Water Bottle 750 ml', $this->findAbstractName($idProductAbstract), 'name written to the abstract');
        $this->assertSame('Steel Water Bottle 750 ml', $this->findConcreteName($idProduct), 'name written to the concrete');
        $this->assertSame(2490, $this->findAbstractGrossPrice($idProductAbstract), 'price written to the abstract');
        $this->assertSame(2490, $this->findConcreteGrossPrice($idProduct), 'price written to the concrete');
        $this->assertGreaterThan(0, SpyProductImageSetQuery::create()->filterByFkProductAbstract($idProductAbstract)->count(), 'image set on the abstract');
        $this->assertGreaterThan(0, SpyProductImageSetQuery::create()->filterByFkProduct($idProduct)->count(), 'image set on the concrete');
        $this->assertSame(static::MERCHANT_REFERENCE_FIRST, $this->findMerchantReference($idProductAbstract));
        $this->assertSame(2, SpyProductAbstractStoreQuery::create()->filterByFkProductAbstract($idProductAbstract)->count(), 'DE and AT store relations');
        $this->assertSame(1, SpyProductCategoryQuery::create()->filterByFkProductAbstract($idProductAbstract)->count(), 'category assigned');
        $this->assertSame('120', (string)(int)$this->findStockQuantity($idProduct));

        $updatedAbstractEntity = SpyProductAbstractQuery::create()->filterBySku(static::SKU_UPDATED)->findOne();
        $this->assertNotNull($updatedAbstractEntity);
        $idUpdatedAbstract = $updatedAbstractEntity->getIdProductAbstract();
        $updatedConcreteEntity = SpyProductQuery::create()->filterByFkProductAbstract($idUpdatedAbstract)->findOne();
        $this->assertSame(static::SKU_UPDATED_CONCRETE, $updatedConcreteEntity->getSku(), 'row 3 updates the existing concrete and creates no second one');
        $this->assertSame(1, SpyProductQuery::create()->filterByFkProductAbstract($idUpdatedAbstract)->count());
        $this->assertSame(static::MERCHANT_REFERENCE_SECOND, $this->findMerchantReference($idUpdatedAbstract), 'merchant reassigned (SUPESC-1183)');
        $this->assertSame(1, SpyMerchantProductAbstractQuery::create()->filterByFkProductAbstract($idUpdatedAbstract)->count(), 'one merchant assignment, not two');
        $this->assertSame(1990, $this->findConcreteGrossPrice($updatedConcreteEntity->getIdProduct()));
        $this->assertSame('35', (string)(int)$this->findStockQuantity($updatedConcreteEntity->getIdProduct()));
    }

    /**
     * @dataProvider priceFormatDataProvider
     */
    public function testImportsPricesInTheJobPriceFormatAndRejectsOnlyTheRowWhosePriceDoesNotMatch(
        string $priceFormat,
        string $matchingAmount,
        string $mismatchingAmount,
        string $expectedErrorMessage,
    ): void {
        // Arrange
        $this->haveSimpleProductToUpdate();
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);
        $rows = $this->replaceDefaultGrossPrices($rows, $propertyNamesInFile, [2 => $matchingAmount, 3 => $mismatchingAmount]);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile, [ProductExperienceManagementConfig::PRICE_FORMAT_STEP_KEY => [ProductExperienceManagementConfig::PRICE_FORMAT_CONFIGURATION_KEY => $priceFormat]]);

        // Assert
        $this->assertSame([3], array_keys($errorsByRow), $this->describeErrors($errorsByRow));
        $this->assertSame([$expectedErrorMessage], $errorsByRow[3]);
        $this->assertSimpleProductGrossPrices(2490);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function priceFormatDataProvider(): array
    {
        return [
            'decimal point' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT,
                '24.90',
                '1.990,00',
                'The \'Price (Default-DE-EUR-Gross)\' value \'1.990,00\' is not valid. Prices should be provided Decimal point (1250.50) format.',
            ],
            'decimal comma' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA,
                '24,90',
                '1990.00',
                'The \'Price (Default-DE-EUR-Gross)\' value \'1990.00\' is not valid. Prices should be provided Decimal comma (1250,50) format.',
            ],
            'decimal point, rounded to the currency fraction digits' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_POINT,
                '24.8951',
                '1.990,00',
                'The \'Price (Default-DE-EUR-Gross)\' value \'1.990,00\' is not valid. Prices should be provided Decimal point (1250.50) format.',
            ],
            'decimal comma, rounded to the currency fraction digits' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_DECIMAL_COMMA,
                '24,9049',
                '1990.00',
                'The \'Price (Default-DE-EUR-Gross)\' value \'1990.00\' is not valid. Prices should be provided Decimal comma (1250,50) format.',
            ],
            'cents' => [
                ProductExperienceManagementConfig::PRICE_FORMAT_CENTS,
                '2490',
                '19.90',
                sprintf(ProductExperienceManagementBusinessTester::ERROR_MESSAGE_CENTS_PRICE_FORMAT, '19.90'),
            ],
        ];
    }

    public function testRejectsASeparatedPriceForAJobWithoutConfiguration(): void
    {
        // Arrange
        $this->haveSimpleProductToUpdate();
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);
        $rows = $this->replaceDefaultGrossPrices($rows, $propertyNamesInFile, [3 => '19.90']);

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([3 => [sprintf(ProductExperienceManagementBusinessTester::ERROR_MESSAGE_CENTS_PRICE_FORMAT, '19.90')]], $errorsByRow);
    }

    public function testImportsTheFirstOfTwoRowsWithTheSameAbstractSkuAndRejectsTheSecond(): void
    {
        // Arrange
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);
        $rows = [2 => $rows[2], 3 => [static::COLUMN_CONCRETE_SKU => static::SKU_SECOND_CONCRETE] + $rows[2]];

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([3], array_keys($errorsByRow), $this->describeErrors($errorsByRow));
        $this->assertStringContainsString("an earlier row of this batch imports the same abstract product with the concrete product 'simple-001-1'", $errorsByRow[3][0]);
        $productAbstractEntity = SpyProductAbstractQuery::create()->filterBySku(static::SKU_NEW)->findOne();
        $this->assertNotNull($productAbstractEntity, 'row 2 creates the abstract product');
        $this->assertSame(1, SpyProductQuery::create()->filterByFkProductAbstract($productAbstractEntity->getIdProductAbstract())->count(), 'row 3 creates no second concrete product');
        $this->assertNull(SpyProductQuery::create()->filterBySku(static::SKU_SECOND_CONCRETE)->findOne());
    }

    public function testRejectsTheRowOfAnAbstractProductWithSeveralConcreteProductsAndWritesNothingForIt(): void
    {
        // Arrange
        $idProductAbstract = $this->haveAbstractProductWithTwoConcreteProducts();
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);
        $rows = [2 => [static::COLUMN_ABSTRACT_SKU => static::SKU_MULTI_CONCRETE] + $rows[2]];

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([2], array_keys($errorsByRow), $this->describeErrors($errorsByRow));
        $this->assertCount(1, $errorsByRow[2], 'the validation step removes the row, so no other step reports it');
        $this->assertStringContainsString('is not a simple product', $errorsByRow[2][0]);
        $this->assertSame(2, SpyProductQuery::create()->filterByFkProductAbstract($idProductAbstract)->count(), 'no third concrete product');
        $this->assertNull(SpyProductQuery::create()->filterBySku(static::SKU_NEW_CONCRETE)->findOne());
        $this->assertSame(0, SpyProductAbstractLocalizedAttributesQuery::create()->filterByFkProductAbstract($idProductAbstract)->count(), 'the abstract steps did not touch the product');
    }

    public function testRejectsANewProductWhoseUrlsAreUsedByAnotherProductAndWritesNothingForIt(): void
    {
        // Arrange
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);
        $this->runImport([2 => $rows[2]], $propertyNamesInFile);
        $rows = [
            2 => [static::COLUMN_ABSTRACT_SKU => static::SKU_URL_TAKEN, static::COLUMN_CONCRETE_SKU => static::SKU_URL_TAKEN_CONCRETE] + $rows[2],
            3 => [
                static::COLUMN_ABSTRACT_SKU => static::SKU_URL_FREE,
                static::COLUMN_CONCRETE_SKU => static::SKU_URL_FREE_CONCRETE,
                static::COLUMN_URL_EN_US => '/en/simple-url-free',
                static::COLUMN_URL_DE_DE => '/de/simple-url-free',
            ] + $rows[2],
        ];

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertSame([2], array_keys($errorsByRow), $this->describeErrors($errorsByRow));
        $this->assertCount(2, $errorsByRow[2], 'the URL of each locale is reported at once');
        $this->assertNull(SpyProductAbstractQuery::create()->filterBySku(static::SKU_URL_TAKEN)->findOne(), 'no abstract product, price, store or category');
        $this->assertNull(SpyProductQuery::create()->filterBySku(static::SKU_URL_TAKEN_CONCRETE)->findOne(), 'no concrete product or stock');
        $this->assertNotNull(SpyProductQuery::create()->filterBySku(static::SKU_URL_FREE_CONCRETE)->findOne(), 'the next row of the batch is imported');
    }

    public function testImportsTheSameRowAgainWithoutAnErrorForItsOwnUrls(): void
    {
        // Arrange
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile] = $this->loadFixture(static::POSITIVE_FILE);
        $this->runImport([2 => $rows[2]], $propertyNamesInFile);

        // Act
        $errorsByRow = $this->runImport([2 => $rows[2]], $propertyNamesInFile);

        // Assert
        $this->assertSame([], $errorsByRow, $this->describeErrors($errorsByRow));
    }

    /**
     * @dataProvider negativeRowDataProvider
     */
    public function testRejectsEveryRowOfTheNegativeExampleFile(int $rowNumber, ?string $expectedErrorFragment, ?string $skuThatMustNotExist): void
    {
        // Arrange
        ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile, 'shortRows' => $shortRows] = $this->loadFixture(static::NEGATIVE_FILE);

        if ($expectedErrorFragment === null) {
            $this->assertContains($rowNumber, $shortRows, 'The engine rejects a row whose column count differs from the header before any step runs');

            return;
        }

        // Act
        $errorsByRow = $this->runImport($rows, $propertyNamesInFile);

        // Assert
        $this->assertArrayHasKey($rowNumber, $errorsByRow, sprintf('Row %d must fail. %s', $rowNumber, $this->describeErrors($errorsByRow)));
        $this->assertStringContainsString($expectedErrorFragment, implode("\n", $errorsByRow[$rowNumber]));

        if ($skuThatMustNotExist !== null) {
            $this->assertNull(SpyProductAbstractQuery::create()->filterBySku($skuThatMustNotExist)->findOne(), sprintf('No abstract product %s is created', $skuThatMustNotExist));
        }
    }

    /**
     * @return array<string, array{0: int, 1: string|null, 2: string|null}>
     */
    public static function negativeRowDataProvider(): array
    {
        return [
            'row 2: empty Abstract SKU' => [2, "Column 'Abstract SKU' has no value for this row. This column cannot be empty", null],
            'row 3: empty Concrete SKU' => [3, "Column 'Concrete SKU' has no value for this row. This column cannot be empty", 'neg-002'],
            'row 4: empty Tax Set Name' => [4, "Column 'Tax Set Name' has no value for this row. Provide a value and try again. Supported values are:", 'neg-003'],
            'row 5: statuses swapped' => [5, "The 'Approval Status' value 'active' is not valid. Supported values are:", 'neg-004'],
            'row 6: unknown statuses' => [6, "The 'Approval Status' value 'published' is not valid. Supported values are:", 'neg-005'],
            'row 7: unknown merchant' => [7, "The 'Merchant' 'MER999999' does not exist in the system. Provide a valid merchant reference, merchant names are not supported.", null],
            'row 8: unknown tax set' => [8, "The 'Tax Set Name' value 'No Such Taxes' is not valid. Supported values are:", 'neg-007'],
            'row 9: unknown category' => [9, 'does not exist in the system. Provide a valid category key. Category names are not supported.', null],
            'row 10: non-numeric stock' => [10, "The 'Stock (Warehouse1)' value 'many' is not valid. Valid values are 0, an integer above 0 or NOOS (Never out of stock)", null],
            'row 11: unknown shipment type' => [11, "The 'Shipment Types' value 'teleport' is not valid. Supported values are:", null],
            'row 12: image is not a URL' => [12, "The image URL 'not-a-url' is not a valid URL", null],
            'row 13: fewer columns than the header' => [13, null, null],
        ];
    }

    /**
     * Mirrors the engine: every step runs over the same step request of the batch in order (so a row the validation
     * step removes never reaches the product steps), then the caches are reset.
     *
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     * @param array<string, array<string, string>> $importJobConfiguration
     *
     * @return array<int, array<string>> error messages by file row number
     */
    protected function runImport(array $rows, array $propertyNamesInFile, array $importJobConfiguration = []): array
    {
        $errorsByRow = [];
        $importStepRequestTransfer = $this->tester
            ->createImportStepRequest($rows, $propertyNamesInFile, ProductExperienceManagementConfig::IMPORT_TYPE_SIMPLE_PRODUCT_CSV)
            ->setImportJobConfiguration($importJobConfiguration);

        foreach ($this->steps as $step) {
            $response = $step->executeBatch($importStepRequestTransfer);

            foreach ($response->getErrors() as $importStepErrorTransfer) {
                $errorsByRow[$importStepErrorTransfer->getCsvRowNumberOrFail()][] = $importStepErrorTransfer->getErrorMessageOrFail();
            }
        }

        $this->resetStepCaches();
        ksort($errorsByRow);

        return $errorsByRow;
    }

    protected function resetStepCaches(): void
    {
        foreach ($this->steps as $step) {
            if ($step instanceof CacheResettableImportStepInterface) {
                $step->resetCache();
            }
        }
    }

    /**
     * Reads a fixture the way `CsvHeaderMapper` does: exact headers map to their system name, placeholder headers are
     * matched by regex and the captured values are lower-cased with `-` turned into `_`.
     *
     * @return array{rows: array<int, array<string, string>>, propertyNamesInFile: array<string, string>, shortRows: array<int>}
     */
    protected function loadFixture(string $fileName): array
    {
        $handle = fopen(codecept_data_dir($fileName), 'r');
        $this->assertNotFalse($handle);
        $headers = fgetcsv($handle, null, ',', '"', '\\');
        $this->assertIsArray($headers);

        $forwardMap = $this->mapHeaders($headers, (new SimpleProductCsvSchemaPlugin())->getSchema());
        $propertyNamesInFile = array_flip($forwardMap);
        $rows = [];
        $shortRows = [];
        $rowNumber = 1;

        while (($values = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $rowNumber++;

            if (count($values) !== count($headers)) {
                $shortRows[] = $rowNumber;

                continue;
            }

            $row = [];

            foreach (array_combine($headers, $values) as $header => $value) {
                $row[$forwardMap[$header]] = $value;
            }

            $rows[$rowNumber] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'propertyNamesInFile' => $propertyNamesInFile, 'shortRows' => $shortRows];
    }

    /**
     * @param array<string> $headers
     * @param array<array{property_name_in_file: string, system_property_name: string}> $schema
     *
     * @return array<string, string> file header => system name
     */
    protected function mapHeaders(array $headers, array $schema): array
    {
        $forwardMap = [];

        foreach ($headers as $header) {
            foreach ($schema as $entry) {
                if ($entry['property_name_in_file'] === $header) {
                    $forwardMap[$header] = $entry['system_property_name'];

                    continue 2;
                }

                if (!str_contains($entry['property_name_in_file'], '{')) {
                    continue;
                }

                preg_match_all('/\{(\w+)\}/', $entry['property_name_in_file'], $placeholderMatches);
                $regex = sprintf('/^%s$/', preg_replace('/\\\{(\w+)\\\}/', '(.+)', preg_quote($entry['property_name_in_file'], '/')));

                if (!preg_match($regex, $header, $captured)) {
                    continue;
                }

                array_shift($captured);
                $replacements = [];

                foreach ($placeholderMatches[1] as $index => $placeholder) {
                    $replacements[sprintf('{%s}', $placeholder)] = strtolower(str_replace('-', '_', $captured[$index]));
                }

                $forwardMap[$header] = strtr($entry['system_property_name'], $replacements);

                continue 2;
            }

            $this->fail(sprintf('Header "%s" of the fixture is not part of the simple product schema', $header));
        }

        return $forwardMap;
    }

    protected function ensureReferenceData(): void
    {
        if (SpyTaxSetQuery::create()->filterByName(static::TAX_SET_NAME)->findOne() === null) {
            $this->tester->haveTaxSet([TaxSetTransfer::NAME => static::TAX_SET_NAME]);
        }

        foreach ([static::MERCHANT_REFERENCE_FIRST, static::MERCHANT_REFERENCE_SECOND] as $merchantReference) {
            if (SpyMerchantQuery::create()->filterByMerchantReference($merchantReference)->findOne() === null) {
                $this->tester->haveMerchant([MerchantTransfer::MERCHANT_REFERENCE => $merchantReference]);
            }
        }

        if (SpyStockQuery::create()->filterByName(static::WAREHOUSE_NAME)->findOne() === null) {
            $stockTransfer = $this->tester->haveStock([StockTransfer::NAME => static::WAREHOUSE_NAME]);
            $this->tester->haveStockStoreRelation($stockTransfer, $this->tester->getLocator()->store()->facade()->getStoreByName(static::STORE_NAME_DE));
        }

        foreach (static::SHIPMENT_TYPE_KEYS as $shipmentTypeKey) {
            if (SpyShipmentTypeQuery::create()->filterByKey($shipmentTypeKey)->findOne() === null) {
                $this->tester->haveShipmentType([ShipmentTypeTransfer::KEY => $shipmentTypeKey, ShipmentTypeTransfer::NAME => ucfirst($shipmentTypeKey)]);
            }
        }

        if (SpyCategoryQuery::create()->filterByCategoryKey(static::CATEGORY_KEY)->findOne() === null) {
            $this->haveBareCategory(static::CATEGORY_KEY);
        }

        $storeFacade = $this->tester->getLocator()->store()->facade();
        $this->assertNotNull($storeFacade->getStoreByName(static::STORE_NAME_DE));
        $this->assertNotNull($storeFacade->getStoreByName(static::STORE_NAME_AT));
    }

    protected function haveBareCategory(string $categoryKey): void
    {
        $categoryTemplateEntity = SpyCategoryTemplateQuery::create()->findOne();
        $this->assertNotNull($categoryTemplateEntity, 'A category template is needed to create the fixture category');

        $categoryEntity = (new SpyCategory())
            ->setCategoryKey($categoryKey)
            ->setFkCategoryTemplate($categoryTemplateEntity->getIdCategoryTemplate())
            ->setIsActive(true);
        $categoryEntity->save();
        $categoryNodeEntity = (new SpyCategoryNode())->setFkCategory($categoryEntity->getIdCategory())->setIsRoot(true);
        $categoryNodeEntity->save();

        $this->tester->addCleanup(static function () use ($categoryNodeEntity, $categoryEntity): void {
            $categoryNodeEntity->delete();
            $categoryEntity->delete();
        });
    }

    /**
     * The product row 3 of the positive file updates: abstract `simple-002` with one concrete of a different SKU,
     * assigned to the first merchant.
     */
    protected function haveSimpleProductToUpdate(): void
    {
        $productConcreteTransfer = $this->tester->haveProduct(
            [ProductConcreteTransfer::SKU => static::SKU_UPDATED_CONCRETE],
            [ProductAbstractTransfer::SKU => static::SKU_UPDATED],
        );
        $merchantEntity = SpyMerchantQuery::create()->filterByMerchantReference(static::MERCHANT_REFERENCE_FIRST)->findOne();
        $this->assertNotNull($merchantEntity);
        $merchantProductAbstractEntity = (new SpyMerchantProductAbstract())
            ->setFkMerchant($merchantEntity->getIdMerchant())
            ->setFkProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail());
        $merchantProductAbstractEntity->save();

        $this->tester->addCleanup(static function () use ($merchantProductAbstractEntity): void {
            $merchantProductAbstractEntity->delete();
        });
    }

    protected function haveAbstractProductWithTwoConcreteProducts(): int
    {
        $productConcreteTransfer = $this->tester->haveProduct(
            [ProductConcreteTransfer::SKU => static::SKU_MULTI_CONCRETE . '-1'],
            [ProductAbstractTransfer::SKU => static::SKU_MULTI_CONCRETE],
        );
        $this->tester->haveProductConcrete([
            ProductConcreteTransfer::SKU => static::SKU_MULTI_CONCRETE . '-2',
            ProductConcreteTransfer::FK_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
            ProductConcreteTransfer::ABSTRACT_SKU => static::SKU_MULTI_CONCRETE,
        ]);

        return $productConcreteTransfer->getFkProductAbstractOrFail();
    }

    protected function findTaxSetId(): int
    {
        return SpyTaxSetQuery::create()->filterByName(static::TAX_SET_NAME)->findOne()?->getIdTaxSet() ?? 0;
    }

    protected function findAbstractName(int $idProductAbstract): ?string
    {
        return SpyProductAbstractLocalizedAttributesQuery::create()
            ->filterByFkProductAbstract($idProductAbstract)
            ->useLocaleQuery()
                ->filterByLocaleName(static::LOCALE_EN_US)
            ->endUse()
            ->findOne()
            ?->getName();
    }

    protected function findConcreteName(int $idProduct): ?string
    {
        return SpyProductLocalizedAttributesQuery::create()
            ->filterByFkProduct($idProduct)
            ->useLocaleQuery()
                ->filterByLocaleName(static::LOCALE_EN_US)
            ->endUse()
            ->findOne()
            ?->getName();
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     * @param array<int, string> $grossAmountsByRowNumber
     *
     * @return array<int, array<string, string>>
     */
    protected function replaceDefaultGrossPrices(array $rows, array $propertyNamesInFile, array $grossAmountsByRowNumber): array
    {
        $priceColumn = (string)array_search(static::FILE_COLUMN_PRICE_DEFAULT_GROSS, $propertyNamesInFile, true);

        foreach ($grossAmountsByRowNumber as $rowNumber => $grossAmount) {
            $rows[$rowNumber][$priceColumn] = $grossAmount;
        }

        return $rows;
    }

    protected function assertSimpleProductGrossPrices(int $expectedGrossPrice): void
    {
        $idProductAbstract = SpyProductAbstractQuery::create()->filterBySku(static::SKU_NEW)->findOne()->getIdProductAbstract();
        $idProduct = SpyProductQuery::create()->filterBySku(static::SKU_NEW_CONCRETE)->findOne()->getIdProduct();
        $this->assertSame($expectedGrossPrice, $this->findAbstractGrossPrice($idProductAbstract));
        $this->assertSame($expectedGrossPrice, $this->findConcreteGrossPrice($idProduct));
    }

    protected function findAbstractGrossPrice(int $idProductAbstract): ?int
    {
        return SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProductAbstract($idProductAbstract)
            ->endUse()
            ->findOne()
            ?->getGrossPrice();
    }

    protected function findConcreteGrossPrice(int $idProduct): ?int
    {
        return SpyPriceProductStoreQuery::create()
            ->usePriceProductQuery()
                ->filterByFkProduct($idProduct)
            ->endUse()
            ->findOne()
            ?->getGrossPrice();
    }

    protected function findMerchantReference(int $idProductAbstract): ?string
    {
        return SpyMerchantProductAbstractQuery::create()
            ->filterByFkProductAbstract($idProductAbstract)
            ->findOne()
            ?->getMerchant()
            ->getMerchantReference();
    }

    protected function findStockQuantity(int $idProduct): ?string
    {
        return SpyStockProductQuery::create()->filterByFkProduct($idProduct)->findOne()?->getQuantity();
    }

    /**
     * @param array<int, array<string>> $errorsByRow
     */
    protected function describeErrors(array $errorsByRow): string
    {
        $lines = [];

        foreach ($errorsByRow as $rowNumber => $messages) {
            $lines[] = sprintf('row %d: %s', $rowNumber, implode(' | ', $messages));
        }

        return implode("\n", $lines);
    }
}
