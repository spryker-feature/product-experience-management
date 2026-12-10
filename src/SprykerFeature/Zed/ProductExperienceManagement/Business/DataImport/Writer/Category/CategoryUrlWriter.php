<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Writer\Category;

use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Orm\Zed\Url\Persistence\SpyUrl;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Orm\Zed\Url\Persistence\SpyUrlRedirect;
use Orm\Zed\Url\Persistence\SpyUrlRedirectQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\Url\Dependency\UrlEvents;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Builder\Category\CategoryUrlPathBuilderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Expander\Category\CategoryPublishEventExpanderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\Reader\Category\CategoryTreeReaderInterface;

class CategoryUrlWriter implements CategoryUrlWriterInterface
{
    /**
     * @uses \Symfony\Component\HttpFoundation\Response::HTTP_MOVED_PERMANENTLY
     */
    protected const int REDIRECT_STATUS_MOVED_PERMANENTLY = 301;

    public function __construct(
        protected CategoryUrlPathBuilderInterface $categoryUrlPathBuilder,
        protected CategoryTreeReaderInterface $categoryTreeReader,
        protected CategoryPublishEventExpanderInterface $categoryPublishEventExpander,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function syncUrlsOfSubtrees(array $nodeIds, ImportStepResponseTransfer $importStepResponseTransfer): void
    {
        $entityIdsIndexedByEventName = [
            UrlEvents::URL_PUBLISH => [],
            UrlEvents::URL_UNPUBLISH => [],
            UrlEvents::ENTITY_SPY_URL_REDIRECT_CREATE => [],
            UrlEvents::ENTITY_SPY_URL_REDIRECT_UPDATE => [],
            UrlEvents::ENTITY_SPY_URL_REDIRECT_DELETE => [],
        ];

        foreach ($nodeIds as $idCategoryNode) {
            $this->syncUrlsOfSubtree($idCategoryNode, $entityIdsIndexedByEventName);
        }

        $this->categoryPublishEventExpander->expandWithPublishEvents($importStepResponseTransfer, $entityIdsIndexedByEventName);
    }

    /**
     * @param array<string, array<int>> $entityIdsIndexedByEventName
     */
    protected function syncUrlsOfSubtree(int $idCategoryNode, array &$entityIdsIndexedByEventName): void
    {
        $subtreeNodeIds = array_keys($this->categoryTreeReader->getSubtreeDepthsIndexedByIdCategoryNode($idCategoryNode));
        $parentNodeIdsIndexedByIdCategoryNode = $this->categoryUrlPathBuilder->getParentNodeIdsIndexedByIdCategoryNode($subtreeNodeIds);
        $namesIndexedByIdNodeAndLocale = $this->categoryUrlPathBuilder->getNamesIndexedByIdCategoryNodeAndIdLocale($subtreeNodeIds);
        $basePathsIndexedByIdLocale = $this->categoryUrlPathBuilder->getPathsIndexedByIdLocale($parentNodeIdsIndexedByIdCategoryNode[$idCategoryNode] ?? null, $this->categoryUrlPathBuilder->getLocaleNamesIndexedByIdLocale($namesIndexedByIdNodeAndLocale));
        $urlEntitiesIndexedByIdNodeAndLocale = $this->getUrlEntitiesIndexedByIdCategoryNodeAndIdLocale($subtreeNodeIds);

        foreach ($this->categoryUrlPathBuilder->planUrlsIndexedByIdCategoryNodeAndIdLocale($subtreeNodeIds, $parentNodeIdsIndexedByIdCategoryNode, $namesIndexedByIdNodeAndLocale, $basePathsIndexedByIdLocale) as $idSubtreeNode => $urlsIndexedByIdLocale) {
            foreach ($urlsIndexedByIdLocale as $idLocale => $url) {
                $this->syncUrl($idSubtreeNode, $idLocale, $url, $urlEntitiesIndexedByIdNodeAndLocale[$idSubtreeNode][$idLocale] ?? null, $entityIdsIndexedByEventName);
            }
        }
    }

    /**
     * @param array<int> $nodeIds
     *
     * @return array<int, array<int, \Orm\Zed\Url\Persistence\SpyUrl>>
     */
    protected function getUrlEntitiesIndexedByIdCategoryNodeAndIdLocale(array $nodeIds): array
    {
        $urlEntitiesIndexedByIdNodeAndLocale = [];

        foreach (SpyUrlQuery::create()->filterByFkResourceCategorynode_In($nodeIds)->find() as $urlEntity) {
            $urlEntitiesIndexedByIdNodeAndLocale[$urlEntity->getFkResourceCategorynode()][$urlEntity->getFkLocale()] = $urlEntity;
        }

        return $urlEntitiesIndexedByIdNodeAndLocale;
    }

    /**
     * @param array<string, array<int>> $entityIdsIndexedByEventName
     */
    protected function syncUrl(int $idCategoryNode, int $idLocale, string $url, ?SpyUrl $urlEntity, array &$entityIdsIndexedByEventName): void
    {
        if ($urlEntity !== null && $urlEntity->getUrl() === $url) {
            return;
        }

        $this->deleteRedirectOccupyingUrl($url, $entityIdsIndexedByEventName);
        $oldUrl = $urlEntity?->getUrl();
        $urlEntity ??= (new SpyUrl())->setFkLocale($idLocale)->setFkResourceCategorynode($idCategoryNode);
        $urlEntity->setUrl($url)->save();
        $entityIdsIndexedByEventName[UrlEvents::URL_PUBLISH][] = (int)$urlEntity->getIdUrl();

        if ($oldUrl !== null) {
            $this->createRedirect($oldUrl, $url, $idLocale, $entityIdsIndexedByEventName);
            $this->retargetRedirects($oldUrl, $url, $entityIdsIndexedByEventName);
        }
    }

    /**
     * @param array<string, array<int>> $entityIdsIndexedByEventName
     */
    protected function deleteRedirectOccupyingUrl(string $url, array &$entityIdsIndexedByEventName): void
    {
        $redirectUrlEntity = SpyUrlQuery::create()
            ->filterByUrl($url)
            ->filterByFkResourceRedirect(null, Criteria::ISNOTNULL)
            ->findOne();

        if ($redirectUrlEntity === null) {
            return;
        }

        $idUrlRedirect = (int)$redirectUrlEntity->getFkResourceRedirect();
        $entityIdsIndexedByEventName[UrlEvents::URL_UNPUBLISH][] = (int)$redirectUrlEntity->getIdUrl();
        $entityIdsIndexedByEventName[UrlEvents::ENTITY_SPY_URL_REDIRECT_DELETE][] = $idUrlRedirect;
        $redirectUrlEntity->delete();
        SpyUrlRedirectQuery::create()->filterByIdUrlRedirect($idUrlRedirect)->delete();
    }

    /**
     * @param array<string, array<int>> $entityIdsIndexedByEventName
     */
    protected function createRedirect(string $oldUrl, string $newUrl, int $idLocale, array &$entityIdsIndexedByEventName): void
    {
        $urlRedirectEntity = (new SpyUrlRedirect())
            ->setToUrl($newUrl)
            ->setStatus(static::REDIRECT_STATUS_MOVED_PERMANENTLY);
        $urlRedirectEntity->save();
        $redirectUrlEntity = (new SpyUrl())
            ->setUrl($oldUrl)
            ->setFkLocale($idLocale)
            ->setFkResourceRedirect($urlRedirectEntity->getIdUrlRedirect());
        $redirectUrlEntity->save();
        $entityIdsIndexedByEventName[UrlEvents::ENTITY_SPY_URL_REDIRECT_CREATE][] = (int)$urlRedirectEntity->getIdUrlRedirect();
        $entityIdsIndexedByEventName[UrlEvents::URL_PUBLISH][] = (int)$redirectUrlEntity->getIdUrl();
    }

    /**
     * @param array<string, array<int>> $entityIdsIndexedByEventName
     */
    protected function retargetRedirects(string $oldUrl, string $newUrl, array &$entityIdsIndexedByEventName): void
    {
        foreach (SpyUrlRedirectQuery::create()->filterByToUrl($oldUrl)->find() as $urlRedirectEntity) {
            $urlRedirectEntity->setToUrl($newUrl)->save();
            $entityIdsIndexedByEventName[UrlEvents::ENTITY_SPY_URL_REDIRECT_UPDATE][] = (int)$urlRedirectEntity->getIdUrlRedirect();
        }
    }
}
