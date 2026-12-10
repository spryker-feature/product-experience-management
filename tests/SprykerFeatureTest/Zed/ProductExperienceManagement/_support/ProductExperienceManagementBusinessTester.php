<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement;

use ArrayObject;
use Codeception\Actor;
use Generated\Shared\Transfer\CategoryConditionsTransfer;
use Generated\Shared\Transfer\CategoryCriteriaTransfer;
use Generated\Shared\Transfer\CategoryImageSetTransfer;
use Generated\Shared\Transfer\CategoryImageTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ProductImageTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryAttribute;
use Orm\Zed\Category\Persistence\SpyCategoryAttributeQuery;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap;
use Orm\Zed\Locale\Persistence\SpyLocaleQuery;
use Orm\Zed\Url\Persistence\Map\SpyUrlTableMap;
use Orm\Zed\Url\Persistence\SpyUrl;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Orm\Zed\Url\Persistence\SpyUrlRedirectQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product\ProductValidationStep;
use SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\CategoryCsvSchemaPlugin;

/**
 * Inherited Methods
 *
 * @method void wantTo($text)
 * @method void wantToTest($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 *
 * @SuppressWarnings(PHPMD)
 */
class ProductExperienceManagementBusinessTester extends Actor
{
    use _generated\ProductExperienceManagementBusinessTesterActions;

    public const string ERROR_MESSAGE_CENTS_PRICE_FORMAT = 'The \'Price (Default-DE-EUR-Gross)\' value \'%s\' is not valid. Prices should be provided Cents, no separator (125050) format.';

    public const string IMPORT_TYPE_CATEGORY_CSV = 'category-csv-import';

    public const string COLUMN_CATEGORY_CODE = 'category_code';

    public const string COLUMN_PARENT_CATEGORY_CODE = 'parent_category_code';

    public const string COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES = 'additional_parent_category_codes';

    public const string COLUMN_STORES = 'stores';

    public const string COLUMN_TEMPLATE = 'template';

    public const string COLUMN_IS_ACTIVE = 'is_active';

    public const string COLUMN_IS_IN_MENU = 'is_in_menu';

    public const string COLUMN_IS_CLICKABLE = 'is_clickable';

    public const string COLUMN_IS_SEARCHABLE = 'is_searchable';

    public const string COLUMN_SORT_ORDER = 'sort_order';

    public const string COLUMN_NAME_EN_US = 'name.en_us';

    public const string COLUMN_NAME_DE_DE = 'name.de_de';

    public const string COLUMN_META_TITLE_EN_US = 'meta_title.en_us';

    public const string COLUMN_IMAGE_SMALL_EN_US_1 = 'image_small.en_us.1';

    public const string COLUMN_IMAGE_LARGE_EN_US_1 = 'image_large.en_us.1';

    public const string COLUMN_IMAGE_LARGE_DEFAULT_1 = 'image_large.default.1';

    public const string LOCALE_EN_US = 'en_US';

    public const string LOCALE_DE_DE = 'de_DE';

    public const string STORE_DE = 'DE';

    public const string STORE_AT = 'AT';

    public const array CATEGORY_CSV_PROPERTY_NAMES_IN_FILE = [
        self::COLUMN_CATEGORY_CODE => 'Category Code',
        self::COLUMN_PARENT_CATEGORY_CODE => 'Parent Category Code',
        self::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES => 'Additional Parent Category Codes',
        self::COLUMN_STORES => 'Stores',
        self::COLUMN_TEMPLATE => 'Template',
        self::COLUMN_IS_ACTIVE => 'Active',
        self::COLUMN_IS_IN_MENU => 'In Menu',
        self::COLUMN_IS_CLICKABLE => 'Clickable',
        self::COLUMN_IS_SEARCHABLE => 'Searchable',
        self::COLUMN_SORT_ORDER => 'Sort Order',
        self::COLUMN_NAME_EN_US => 'Name (EN-US)',
        self::COLUMN_NAME_DE_DE => 'Name (DE-DE)',
        self::COLUMN_META_TITLE_EN_US => 'Meta Title (EN-US)',
        self::COLUMN_IMAGE_SMALL_EN_US_1 => 'Image Small (EN-US-1)',
        self::COLUMN_IMAGE_LARGE_EN_US_1 => 'Image Large (EN-US-1)',
        self::COLUMN_IMAGE_LARGE_DEFAULT_1 => 'Image Large (Default-1)',
    ];

    protected const string LOCALE_NAME = 'en_US';

    protected const string CATEGORY_CSV_KEY_PREFIX = 'csv-test-';

    protected const string HEADER_PATTERN = '/^(.+?)(?: \((.+)\))?$/';

    public function getBusinessFactory(): ProductExperienceManagementBusinessFactory
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->getFactory();

        return $factory;
    }

    public function setUpCategoryImportDependencies(): void
    {
        $this->resetCategoryImportCaches();
        $this->havePluginForSavingCategoryStoreRelations();
    }

    public function resetCategoryImportCaches(): void
    {
        $this->getBusinessFactory()->createCategoryValidationStep()->resetCache();
    }

    /**
     * @param array<string> $storeNames
     */
    public function haveCategoryWithStores(array $storeNames): CategoryTransfer
    {
        $storeIds = [];

        foreach ($this->getLocator()->store()->facade()->getAllStores() as $storeTransfer) {
            if (in_array($storeTransfer->getNameOrFail(), $storeNames, true)) {
                $storeIds[] = $storeTransfer->getIdStoreOrFail();
            }
        }

        return $this->haveLocalizedCategory([CategoryTransfer::STORE_RELATION => (new StoreRelationTransfer())->setIdStores($storeIds)->toArray()]);
    }

    public function haveRootCategory(): CategoryTransfer
    {
        $categoryTransfer = $this->haveLocalizedCategoryTransfer([
            CategoryTransfer::CATEGORY_NODE => (new NodeTransfer())->setIsRoot(true)->setIsMain(true),
            CategoryTransfer::PARENT_CATEGORY_NODE => null,
        ]);
        $this->getLocator()->category()->facade()->create($categoryTransfer);

        return $categoryTransfer;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     */
    public function createCategoryImportStepRequest(
        array $rows,
        array $propertyNamesInFile = self::CATEGORY_CSV_PROPERTY_NAMES_IN_FILE,
        string $importType = self::IMPORT_TYPE_CATEGORY_CSV,
    ): ImportStepRequestTransfer {
        return (new ImportStepRequestTransfer())
            ->setImportType($importType)
            ->setRows($rows)
            ->setPropertyNamesInFile($propertyNamesInFile);
    }

    /**
     * @param array<string, string> $cells
     *
     * @return array<string, string>
     */
    public function buildCategoryRow(array $cells): array
    {
        return $cells;
    }

    public function generateCategoryKey(string $suffix): string
    {
        return uniqid(sprintf('%s%s-', static::CATEGORY_CSV_KEY_PREFIX, $suffix), true);
    }

    public function findCategoryByKey(string $categoryKey): ?CategoryTransfer
    {
        $categoryCriteriaTransfer = (new CategoryCriteriaTransfer())->setCategoryConditions(
            (new CategoryConditionsTransfer())->addCategoryKey($categoryKey)->setWithParentCategory(true),
        );
        $categories = $this->getLocator()->category()->facade()->getCategoryCollection($categoryCriteriaTransfer)->getCategories();

        return $categories->count() === 0 ? null : $categories->offsetGet(0);
    }

    public function findCategoryName(string $categoryKey, string $localeName): ?string
    {
        foreach ($this->findCategoryByKey($categoryKey)?->getLocalizedAttributes() ?? [] as $categoryLocalizedAttributesTransfer) {
            if ($categoryLocalizedAttributesTransfer->getLocaleOrFail()->getLocaleName() === $localeName) {
                return $categoryLocalizedAttributesTransfer->getName();
            }
        }

        return null;
    }

    public function findParentCategoryKey(string $categoryKey): ?string
    {
        $idParentCategory = $this->findCategoryByKey($categoryKey)?->getParentCategoryNode()?->getFkCategory();

        if ($idParentCategory === null) {
            return null;
        }

        return $this->getLocator()->category()->facade()->findCategoryById($idParentCategory)?->getCategoryKey();
    }

    /**
     * @return array<string>
     */
    public function findCategoryStoreNames(string $categoryKey): array
    {
        $storeNamesById = [];

        foreach ($this->getLocator()->store()->facade()->getAllStores() as $storeTransfer) {
            $storeNamesById[$storeTransfer->getIdStoreOrFail()] = $storeTransfer->getNameOrFail();
        }

        $storeNames = [];

        foreach ($this->findCategoryByKey($categoryKey)?->getStoreRelation()?->getIdStores() ?? [] as $idStore) {
            $storeNames[] = $storeNamesById[$idStore];
        }

        sort($storeNames);

        return $storeNames;
    }

    public function haveUrlOfAnotherPage(string $url, string $localeName): void
    {
        $idLocale = (int)SpyLocaleQuery::create()->filterByLocaleName($localeName)->select([SpyLocaleTableMap::COL_ID_LOCALE])->findOne();
        (new SpyUrl())->setUrl($url)->setFkLocale($idLocale)->save();
    }

    public function renameCategoryTemplate(string $name, string $newName): void
    {
        SpyCategoryTemplateQuery::create()->findOneByName($name)?->setName($newName)->save();
    }

    /**
     * @return array<string, string> Locale name => URL of the main node
     */
    public function findCategoryNodeUrls(string $categoryKey): array
    {
        $idCategoryNode = $this->findCategoryByKey($categoryKey)?->getCategoryNode()?->getIdCategoryNode();
        $urlRows = SpyUrlQuery::create()
            ->filterByFkResourceCategorynode((int)$idCategoryNode)
            ->joinSpyLocale()
            ->select([SpyLocaleTableMap::COL_LOCALE_NAME, SpyUrlTableMap::COL_URL])
            ->find();
        $urls = [];

        foreach ($urlRows as $urlRow) {
            $urls[(string)$urlRow[SpyLocaleTableMap::COL_LOCALE_NAME]] = (string)$urlRow[SpyUrlTableMap::COL_URL];
        }

        return $urls;
    }

    /**
     * @return array<string> Keys of the categories above the main node, the root first, read from the closure table
     */
    public function findAscendantCategoryKeys(string $categoryKey): array
    {
        $idCategoryNode = $this->findCategoryByKey($categoryKey)?->getCategoryNode()?->getIdCategoryNode();
        $ascendantRows = SpyCategoryNodeQuery::create()
            ->useClosureTableQuery()
                ->filterByFkCategoryNodeDescendant((int)$idCategoryNode)
                ->filterByDepth(0, Criteria::GREATER_THAN)
                ->orderByDepth(Criteria::DESC)
            ->endUse()
            ->joinCategory()
            ->select([SpyCategoryTableMap::COL_CATEGORY_KEY])
            ->find();
        $categoryKeys = [];

        foreach ($ascendantRows as $ascendantCategoryKey) {
            $categoryKeys[] = (string)$ascendantCategoryKey;
        }

        return $categoryKeys;
    }

    /**
     * @return array<string, array<int, string>> Locale name or `Default` => sort order => large image URL
     */
    public function findCategoryLargeImageUrls(string $categoryKey): array
    {
        $idCategory = $this->findCategoryByKey($categoryKey)?->getIdCategory();
        $imageUrls = [];

        foreach ($idCategory === null ? [] : $this->getLocator()->categoryImage()->facade()->getCategoryImageSetsByIdCategory($idCategory) as $categoryImageSetTransfer) {
            $locale = $categoryImageSetTransfer->getLocale()?->getLocaleName() ?? 'Default';

            foreach ($categoryImageSetTransfer->getCategoryImages() as $categoryImageTransfer) {
                $imageUrls[$locale][$categoryImageTransfer->getSortOrderOrFail()] = (string)$categoryImageTransfer->getExternalUrlLarge();
            }
        }

        return $imageUrls;
    }

    /**
     * @return array{0: array<int, array<string, string>>, 1: array<string, string>}
     */
    public function loadCategoryFixture(string $fileName): array
    {
        $handle = fopen(codecept_data_dir($fileName), 'r');
        $this->assertNotFalse($handle);
        $headers = fgetcsv($handle);
        $this->assertIsArray($headers);
        $forwardMap = [];

        foreach ($headers as $header) {
            $forwardMap[$header] = $this->mapCategoryHeader((string)$header);
        }

        $rows = [];
        $rowNumber = 1;

        while (($rawRow = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $row = [];

            foreach (array_combine($headers, $rawRow) as $header => $value) {
                $row[$forwardMap[$header]] = (string)$value;
            }

            $rows[$rowNumber] = $row;
        }

        fclose($handle);

        return [$rows, array_flip($forwardMap)];
    }

    protected function mapCategoryHeader(string $header): string
    {
        $systemPropertyNames = array_column((new CategoryCsvSchemaPlugin())->getSchema(), 'system_property_name', 'property_name_in_file');

        if (isset($systemPropertyNames[$header])) {
            return (string)$systemPropertyNames[$header];
        }

        preg_match(static::HEADER_PATTERN, $header, $matches);
        $systemName = strtolower(str_replace(' ', '_', $matches[1]));

        if (!isset($matches[2])) {
            return $systemName;
        }

        return sprintf('%s.%s', $systemName, strtolower(str_replace('-', '.', str_replace(['DE-DE', 'EN-US'], ['de_de', 'en_us'], $matches[2]))));
    }

    /**
     * @return array<int> Ids of the non-main nodes of the category
     */
    public function findExtraCategoryNodeIds(string $categoryKey): array
    {
        $idCategory = $this->findCategoryByKey($categoryKey)?->getIdCategory();
        $nodeIds = [];

        if ($idCategory === null) {
            return [];
        }

        $nodeRows = SpyCategoryNodeQuery::create()
            ->filterByFkCategory($idCategory)
            ->filterByIsMain(false)
            ->select([SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, SpyCategoryNodeTableMap::COL_FK_CATEGORY])
            ->find();

        foreach ($nodeRows as $nodeRow) {
            $nodeIds[] = (int)$nodeRow[SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE];
        }

        return $nodeIds;
    }

    public function haveCategoryNameInLocale(string $categoryKey, string $localeName, string $name): void
    {
        $localeEntity = SpyLocaleQuery::create()->filterByLocaleName($localeName)->findOneOrCreate();

        if ($localeEntity->isNew()) {
            $localeEntity->setIsActive(true)->save();
        }

        (new SpyCategoryAttribute())
            ->setFkCategory($this->findCategoryByKey($categoryKey)?->getIdCategoryOrFail())
            ->setFkLocale($localeEntity->getIdLocale())
            ->setName($name)
            ->save();
    }

    public function removeCategoryNameAndUrlInLocale(string $categoryKey, string $localeName): void
    {
        $categoryTransfer = $this->findCategoryByKey($categoryKey);
        $idLocale = $this->getLocator()->locale()->facade()->getLocale($localeName)->getIdLocaleOrFail();
        SpyCategoryAttributeQuery::create()
            ->filterByFkCategory($categoryTransfer?->getIdCategoryOrFail())
            ->filterByFkLocale($idLocale)
            ->delete();
        SpyUrlQuery::create()
            ->filterByFkResourceCategorynode($categoryTransfer?->getCategoryNode()?->getIdCategoryNode())
            ->filterByFkLocale($idLocale)
            ->delete();
    }

    /**
     * @return string|null Target of the redirect whose source is the URL, null when the URL is no redirect source
     */
    public function findRedirectTargetUrl(string $fromUrl): ?string
    {
        $redirectUrlEntity = SpyUrlQuery::create()
            ->filterByUrl($fromUrl)
            ->filterByFkResourceRedirect(null, Criteria::ISNOTNULL)
            ->findOne();

        if ($redirectUrlEntity === null) {
            return null;
        }

        return SpyUrlRedirectQuery::create()->findOneByIdUrlRedirect($redirectUrlEntity->getFkResourceRedirect())?->getToUrl();
    }

    /**
     * @param array<int> $categoryNodeIds
     *
     * @return array<int>
     */
    public function findUrlIdsOfCategoryNodes(array $categoryNodeIds): array
    {
        if ($categoryNodeIds === []) {
            return [];
        }

        $urlIds = [];
        $urlRows = SpyUrlQuery::create()
            ->filterByFkResourceCategorynode_In($categoryNodeIds)
            ->orderByIdUrl()
            ->select([SpyUrlTableMap::COL_ID_URL, SpyUrlTableMap::COL_FK_RESOURCE_CATEGORYNODE])
            ->find();

        foreach ($urlRows as $urlRow) {
            $urlIds[] = (int)$urlRow[SpyUrlTableMap::COL_ID_URL];
        }

        return $urlIds;
    }

    /**
     * @param array<array{int, string}> $sortOrdersAndLargeUrls Sort order and large URL of each image
     */
    public function haveDefaultCategoryImageSet(CategoryTransfer $categoryTransfer, string $localeName, array $sortOrdersAndLargeUrls): void
    {
        $categoryImageSetTransfer = (new CategoryImageSetTransfer())
            ->setName('default')
            ->setIdCategory($categoryTransfer->getIdCategoryOrFail())
            ->setLocale($this->getLocator()->locale()->facade()->getLocale($localeName));

        foreach ($sortOrdersAndLargeUrls as [$sortOrder, $largeUrl]) {
            $categoryImageSetTransfer->addCategoryImage((new CategoryImageTransfer())->setSortOrder($sortOrder)->setExternalUrlSmall($largeUrl)->setExternalUrlLarge($largeUrl));
        }

        $this->getLocator()->categoryImage()->facade()->createCategoryImageSetsForCategory(
            (new CategoryTransfer())->setIdCategory($categoryTransfer->getIdCategoryOrFail())->addImageSet($categoryImageSetTransfer),
        );
    }

    /**
     * @param array<int, string> $urlsIndexedBySortOrder
     */
    public function haveProductAbstractImageSetWithoutLocale(int $idProductAbstract, string $imageSetName, array $urlsIndexedBySortOrder): void
    {
        $productImageSetTransfer = (new ProductImageSetTransfer())
            ->setName($imageSetName)
            ->setIdProductAbstract($idProductAbstract);

        foreach ($urlsIndexedBySortOrder as $sortOrder => $url) {
            $productImageSetTransfer->addProductImage((new ProductImageTransfer())->setSortOrder($sortOrder)->setExternalUrlSmall($url)->setExternalUrlLarge($url));
        }

        $this->getLocator()->productImage()->facade()->saveProductImageSet($productImageSetTransfer);
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, string> $propertyNamesInFile
     */
    public function createImportStepRequest(
        array $rows,
        array $propertyNamesInFile = [],
        string $importType = ProductExperienceManagementConfig::IMPORT_TYPE_PRODUCT_CSV,
    ): ImportStepRequestTransfer {
        return (new ImportStepRequestTransfer())
            ->setImportType($importType)
            ->setRows($rows)
            ->setPropertyNamesInFile($propertyNamesInFile);
    }

    /**
     * Runs the validators the way the product validation step does, then the import step on the rows they leave.
     *
     * @param array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface> $productRowValidators
     * @param array<\SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Product\ProductRowValidatorInterface> $productBatchValidators
     */
    public function executeImportStepAfterValidation(
        ImportStepInterface $importStep,
        ImportStepRequestTransfer $importStepRequestTransfer,
        array $productRowValidators,
        array $productBatchValidators = [],
    ): ImportStepResponseTransfer {
        $importStepResponseTransfer = (new ProductValidationStep($productRowValidators, $productBatchValidators))->executeBatch($importStepRequestTransfer);
        $writeStepResponseTransfer = $importStep->executeBatch($importStepRequestTransfer);

        foreach ($writeStepResponseTransfer->getErrors() as $importStepErrorTransfer) {
            $importStepResponseTransfer->addError($importStepErrorTransfer);
        }

        foreach ($writeStepResponseTransfer->getPublishEvents() as $importPublishEventTransfer) {
            $importStepResponseTransfer->addPublishEvent($importPublishEventTransfer);
        }

        return $importStepResponseTransfer->setIsSuccessful($importStepResponseTransfer->getIsSuccessful() && $writeStepResponseTransfer->getIsSuccessful());
    }

    public function haveCompanyBusinessUnitOfCompany(CompanyTransfer $companyTransfer): CompanyBusinessUnitTransfer
    {
        return $this->haveCompanyBusinessUnit([CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail()]);
    }

    public function haveCustomerWithCompanyUser(CompanyTransfer $companyTransfer): CustomerTransfer
    {
        $customerTransfer = $this->haveCustomer([LocaleTransfer::LOCALE_NAME => static::LOCALE_NAME]);

        $this->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
        ]);

        return $customerTransfer;
    }

    /**
     * @param list<\Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     */
    public function createCustomerItemNumberCollectionRequest(
        array $customerItemNumberTransfers,
        ?bool $isTransactional = null,
    ): CustomerItemNumberCollectionRequestTransfer {
        return (new CustomerItemNumberCollectionRequestTransfer())
            ->setCustomerItemNumbers(new ArrayObject($customerItemNumberTransfers))
            ->setIsTransactional($isTransactional);
    }

    public function createCompanyCustomerItemNumber(int $idCompany, int $idProductConcrete, string $itemNumber): CustomerItemNumberTransfer
    {
        return (new CustomerItemNumberTransfer())
            ->setIdCompany($idCompany)
            ->setIdProductConcrete($idProductConcrete)
            ->setItemNumber($itemNumber);
    }

    /**
     * @return array<string, string>
     */
    public function getErrorMessagesIndexedByEntityIdentifier(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
    ): array {
        $errorMessages = [];

        foreach ($customerItemNumberCollectionResponseTransfer->getErrors() as $errorTransfer) {
            $errorMessages[(string)$errorTransfer->getEntityIdentifier()] = (string)$errorTransfer->getMessage();
        }

        ksort($errorMessages);

        return $errorMessages;
    }
}
