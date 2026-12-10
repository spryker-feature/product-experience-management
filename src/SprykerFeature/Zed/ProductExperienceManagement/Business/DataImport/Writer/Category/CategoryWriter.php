<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\ImportRowValidationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryStoreTableMap;
use Orm\Zed\Category\Persistence\SpyCategory;
use Orm\Zed\Category\Persistence\SpyCategoryAttributeQuery;
use Orm\Zed\Category\Persistence\SpyCategoryNode;
use Orm\Zed\Category\Persistence\SpyCategoryQuery;
use Orm\Zed\Category\Persistence\SpyCategoryStore;
use Orm\Zed\Category\Persistence\SpyCategoryStoreQuery;
use Propel\Runtime\Map\TableMap;
use Spryker\Zed\Category\Dependency\CategoryEvents;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category\CategoryDataSetInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category\CategoryPublishEventExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryRowReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryStoreResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Resolver\Category\CategoryTreeResolverInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Validator\Category\CategoryUrlValidatorInterface;

class CategoryWriter implements CategoryWriterInterface
{
    use TransactionTrait;

    public function __construct(
        protected CategoryNodeWriterInterface $categoryNodeWriter,
        protected CategoryUrlValidatorInterface $categoryUrlValidator,
        protected CategoryRowReaderInterface $categoryRowReader,
        protected CategoryTreeResolverInterface $categoryTreeResolver,
        protected CategoryStoreResolverInterface $categoryStoreResolver,
        protected CategoryPublishEventExpanderInterface $categoryPublishEventExpander,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function validateUrls(
        array $row,
        int $rowNumber,
        ?CategoryTransfer $categoryTransfer,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode
    ): ImportRowValidationCollectionTransfer {
        $idParentCategoryNode = $this->categoryTreeResolver->findParentCategory($row, $categoriesIndexedByKey)?->getCategoryNode()?->getIdCategoryNode()
            ?? $categoryTransfer?->getParentCategoryNode()?->getIdCategoryNode();
        $extraParentNodeIds = $categoryTransfer !== null && $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES) === ''
            ? null
            : $this->categoryTreeResolver->getExtraParentNodeIds($row, $categoriesIndexedByKey);

        return $this->categoryUrlValidator->validateUrls(
            $rowNumber,
            $this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE),
            $categoryTransfer?->getIdCategory(),
            $this->categoryRowReader->getNamesIndexedByIdLocale($row, $localeIdsIndexedByLocaleCode),
            $idParentCategoryNode,
            $extraParentNodeIds,
        );
    }

    /**
     * {@inheritDoc}
     */
    public function createCategory(
        array $row,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $storeIdsIndexedByName,
        array $templateIdsIndexedByName,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): CategoryTransfer {
        return $this->getTransactionHandler()->handleTransaction(
            fn (): CategoryTransfer => $this->executeCreateCategoryTransaction($row, $categoriesIndexedByKey, $localeIdsIndexedByLocaleCode, $storeIdsIndexedByName, $templateIdsIndexedByName, $importStepResponseTransfer),
        );
    }

    /**
     * {@inheritDoc}
     */
    public function updateCategory(
        array $row,
        CategoryTransfer $categoryTransfer,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $storeIdsIndexedByName,
        array $templateIdsIndexedByName,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): CategoryTransfer {
        return $this->getTransactionHandler()->handleTransaction(
            fn (): CategoryTransfer => $this->executeUpdateCategoryTransaction($row, $categoryTransfer, $categoriesIndexedByKey, $localeIdsIndexedByLocaleCode, $storeIdsIndexedByName, $templateIdsIndexedByName, $importStepResponseTransfer),
        );
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<string, int> $storeIdsIndexedByName
     * @param array<string, int> $templateIdsIndexedByName
     */
    protected function executeCreateCategoryTransaction(
        array $row,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $storeIdsIndexedByName,
        array $templateIdsIndexedByName,
        ImportStepResponseTransfer $importStepResponseTransfer
    ): CategoryTransfer {
        $parentCategoryTransfer = $this->categoryTreeResolver->findParentCategory($row, $categoriesIndexedByKey);
        $categoryEntity = (new SpyCategory())
            ->setCategoryKey($this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_CATEGORY_CODE))
            ->setIsActive($this->categoryRowReader->isFlagCellOn($row, CategoryDataSetInterface::COLUMN_IS_ACTIVE))
            ->setIsInMenu($this->categoryRowReader->isFlagCellOn($row, CategoryDataSetInterface::COLUMN_IS_IN_MENU))
            ->setIsClickable($this->categoryRowReader->isFlagCellOn($row, CategoryDataSetInterface::COLUMN_IS_CLICKABLE))
            ->setIsSearchable($this->categoryRowReader->isFlagCellOn($row, CategoryDataSetInterface::COLUMN_IS_SEARCHABLE))
            ->setFkCategoryTemplate($this->categoryRowReader->findIdCategoryTemplate($row, $templateIdsIndexedByName) ?? $templateIdsIndexedByName[CategoryReaderInterface::CATEGORY_TEMPLATE_DEFAULT]);
        $categoryEntity->save();
        $idCategory = $categoryEntity->getIdCategory();
        $this->saveLocalizedAttributes($idCategory, $row, $localeIdsIndexedByLocaleCode);
        $storeIds = $this->categoryStoreResolver->findStoreIds($row, $storeIdsIndexedByName) ?? $parentCategoryTransfer?->getStoreRelation()?->getIdStores() ?? [];
        $this->createStoreRelations($idCategory, $storeIds);
        $mainNodeEntity = $this->categoryNodeWriter->createNodes(
            $idCategory,
            $parentCategoryTransfer?->getCategoryNode()?->getIdCategoryNode(),
            (int)$this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_SORT_ORDER),
            $this->categoryTreeResolver->getExtraParentNodeIds($row, $categoriesIndexedByKey),
            $importStepResponseTransfer,
        );
        $this->categoryPublishEventExpander->expandWithPublishEvents($importStepResponseTransfer, [CategoryEvents::CATEGORY_TREE_PUBLISH => [$idCategory]]);

        return $this->createCategoryView($categoryEntity, $mainNodeEntity, $parentCategoryTransfer?->getCategoryNode(), $storeIds);
    }

    /**
     * @param array<string, string> $row
     * @param array<string, \Generated\Shared\Transfer\CategoryTransfer> $categoriesIndexedByKey
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     * @param array<string, int> $storeIdsIndexedByName
     * @param array<string, int> $templateIdsIndexedByName
     */
    protected function executeUpdateCategoryTransaction(
        array $row,
        CategoryTransfer $categoryTransfer,
        array $categoriesIndexedByKey,
        array $localeIdsIndexedByLocaleCode,
        array $storeIdsIndexedByName,
        array $templateIdsIndexedByName,
        ImportStepResponseTransfer $importStepResponseTransfer,
    ): CategoryTransfer {
        $idCategory = $categoryTransfer->getIdCategoryOrFail();
        $this->updateCategoryEntity($idCategory, $row, $templateIdsIndexedByName);
        $this->saveLocalizedAttributes($idCategory, $row, $localeIdsIndexedByLocaleCode);
        $storeIds = $this->categoryStoreResolver->findStoreIds($row, $storeIdsIndexedByName);
        $this->updateStoreRelations($idCategory, $storeIds);

        if ($storeIds !== null) {
            $categoryTransfer->setStoreRelation((new StoreRelationTransfer())->setIdStores($storeIds));
        }

        $parentCategoryTransfer = $this->categoryTreeResolver->findParentCategory($row, $categoriesIndexedByKey);
        $sortOrder = $this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_SORT_ORDER)
            ? (int)$this->categoryRowReader->getCellValue($row, CategoryDataSetInterface::COLUMN_SORT_ORDER)
            : null;
        $extraParentNodeIds = $this->categoryRowReader->hasColumn($row, CategoryDataSetInterface::COLUMN_ADDITIONAL_PARENT_CATEGORY_CODES)
            ? $this->categoryTreeResolver->getExtraParentNodeIds($row, $categoriesIndexedByKey)
            : null;
        $this->categoryNodeWriter->updateNodes(
            $categoryTransfer->getCategoryNodeOrFail()->getIdCategoryNodeOrFail(),
            $parentCategoryTransfer?->getCategoryNode()?->getIdCategoryNode(),
            $sortOrder,
            $extraParentNodeIds,
            $importStepResponseTransfer,
        );

        if ($parentCategoryTransfer !== null) {
            $categoryTransfer->setParentCategoryNode($parentCategoryTransfer->getCategoryNode());
        }

        $this->categoryPublishEventExpander->expandWithPublishEvents($importStepResponseTransfer, [CategoryEvents::CATEGORY_TREE_PUBLISH => [$idCategory]]);

        return $categoryTransfer;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $templateIdsIndexedByName
     */
    protected function updateCategoryEntity(int $idCategory, array $row, array $templateIdsIndexedByName): void
    {
        $categoryEntity = SpyCategoryQuery::create()->findOneByIdCategory($idCategory);

        if ($categoryEntity === null) {
            return;
        }

        foreach (CategoryDataSetInterface::FLAG_COLUMNS as $column) {
            if ($this->categoryRowReader->hasColumn($row, $column)) {
                $categoryEntity->setByName($column, $this->categoryRowReader->isFlagCellOn($row, $column), TableMap::TYPE_FIELDNAME);
            }
        }

        $idCategoryTemplate = $this->categoryRowReader->findIdCategoryTemplate($row, $templateIdsIndexedByName);

        if ($idCategoryTemplate !== null) {
            $categoryEntity->setFkCategoryTemplate($idCategoryTemplate);
        }

        if ($categoryEntity->isModified()) {
            $categoryEntity->save();
        }
    }

    /**
     * @param array<string, string> $row
     * @param array<string, int> $localeIdsIndexedByLocaleCode
     */
    protected function saveLocalizedAttributes(int $idCategory, array $row, array $localeIdsIndexedByLocaleCode): void
    {
        foreach ($this->categoryRowReader->extractLocalizedCellsIndexedByLocaleCode($row) as $localeCode => $cells) {
            $cells = array_map(static fn (string $cell): ?string => trim($cell) === '' ? null : trim($cell), $cells);

            if (!isset($localeIdsIndexedByLocaleCode[$localeCode])) {
                continue;
            }

            $categoryAttributeEntity = SpyCategoryAttributeQuery::create()
                ->filterByFkCategory($idCategory)
                ->filterByFkLocale($localeIdsIndexedByLocaleCode[$localeCode])
                ->findOneOrCreate();

            if ($categoryAttributeEntity->isNew() && ($cells[CategoryDataSetInterface::COLUMN_PREFIX_NAME] ?? null) === null) {
                continue;
            }

            $categoryAttributeEntity->fromArray($cells, TableMap::TYPE_FIELDNAME);

            if ($categoryAttributeEntity->isNew() || $categoryAttributeEntity->isModified()) {
                $categoryAttributeEntity->save();
            }
        }
    }

    /**
     * @param array<int> $storeIds
     */
    protected function createCategoryView(
        SpyCategory $categoryEntity,
        SpyCategoryNode $mainNodeEntity,
        ?NodeTransfer $parentNodeTransfer,
        array $storeIds
    ): CategoryTransfer {
        return (new CategoryTransfer())
            ->setIdCategory($categoryEntity->getIdCategory())
            ->setCategoryKey($categoryEntity->getCategoryKey())
            ->setIsActive($categoryEntity->getIsActive())
            ->setIsInMenu($categoryEntity->getIsInMenu())
            ->setIsClickable($categoryEntity->getIsClickable())
            ->setIsSearchable($categoryEntity->getIsSearchable())
            ->setFkCategoryTemplate($categoryEntity->getFkCategoryTemplate())
            ->setCategoryNode(
                (new NodeTransfer())
                    ->setIdCategoryNode($mainNodeEntity->getIdCategoryNode())
                    ->setFkCategory($categoryEntity->getIdCategory())
                    ->setIsRoot($mainNodeEntity->getIsRoot())
                    ->setIsMain(true)
                    ->setNodeOrder($mainNodeEntity->getNodeOrder())
                    ->setFkParentCategoryNode($mainNodeEntity->getFkParentCategoryNode()),
            )
            ->setParentCategoryNode($parentNodeTransfer)
            ->setStoreRelation((new StoreRelationTransfer())->setIdStores($storeIds));
    }

    /**
     * @param array<int> $storeIds
     */
    protected function createStoreRelations(int $idCategory, array $storeIds): void
    {
        foreach (array_unique($storeIds) as $idStore) {
            (new SpyCategoryStore())
                ->setFkCategory($idCategory)
                ->setFkStore($idStore)
                ->save();
        }
    }

    /**
     * @param array<int>|null $storeIds
     */
    protected function updateStoreRelations(int $idCategory, ?array $storeIds): void
    {
        if ($storeIds === null) {
            return;
        }

        $currentStoreIds = $this->getCurrentStoreIds($idCategory);
        $this->createStoreRelations($idCategory, array_diff($storeIds, $currentStoreIds));
        $storeIdsToDelete = array_values(array_diff($currentStoreIds, $storeIds));

        if ($storeIdsToDelete !== []) {
            SpyCategoryStoreQuery::create()
                ->filterByFkCategory($idCategory)
                ->filterByFkStore_In($storeIdsToDelete)
                ->delete();
        }
    }

    /**
     * @return array<int>
     */
    protected function getCurrentStoreIds(int $idCategory): array
    {
        $storeIds = [];
        $storeRows = SpyCategoryStoreQuery::create()
            ->filterByFkCategory($idCategory)
            ->select([SpyCategoryStoreTableMap::COL_FK_CATEGORY, SpyCategoryStoreTableMap::COL_FK_STORE])
            ->find();

        foreach ($storeRows as $storeRow) {
            $storeIds[] = (int)$storeRow[SpyCategoryStoreTableMap::COL_FK_STORE];
        }

        return $storeIds;
    }
}
