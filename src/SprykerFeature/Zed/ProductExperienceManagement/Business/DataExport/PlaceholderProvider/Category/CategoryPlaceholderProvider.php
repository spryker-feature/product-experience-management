<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataExport\PlaceholderProvider\Category;

use Orm\Zed\CategoryImage\Persistence\Map\SpyCategoryImageSetTableMap;
use Orm\Zed\CategoryImage\Persistence\Map\SpyCategoryImageSetToCategoryImageTableMap;
use Orm\Zed\CategoryImage\Persistence\SpyCategoryImageSetToCategoryImageQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ColumnPlaceholderProviderInterface;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;

class CategoryPlaceholderProvider implements ColumnPlaceholderProviderInterface
{
    protected const string PLACEHOLDER_LOCALE = 'locale';

    protected const string PLACEHOLDER_IMAGE_LOCALE = 'image_locale';

    protected const string PLACEHOLDER_SORT_ORDER = 'sort_order';

    protected const string IMAGE_LOCALE_DEFAULT = 'Default';

    protected const string IMAGE_SET_NAME_DEFAULT = 'default';

    protected const int MIN_NUMBER_OF_IMAGE_COLUMNS = 1;

    protected const int FIRST_IMAGE_NUMBER = 1;

    protected const string LOCALE_SEPARATOR = '_';

    protected const string LOCALE_CODE_SEPARATOR = '-';

    protected const string ALIAS_NUMBER_OF_IMAGES = 'numberOfImages';

    public function __construct(
        protected LocaleFacadeInterface $localeFacade,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, array<string>>
     */
    public function getPlaceholderValues(): array
    {
        $locales = [];

        foreach ($this->localeFacade->getLocaleCollection() as $localeTransfer) {
            $locales[] = strtoupper(str_replace(static::LOCALE_SEPARATOR, static::LOCALE_CODE_SEPARATOR, $localeTransfer->getLocaleNameOrFail()));
        }

        return [
            static::PLACEHOLDER_LOCALE => $locales,
            static::PLACEHOLDER_IMAGE_LOCALE => [...$locales, static::IMAGE_LOCALE_DEFAULT],
            static::PLACEHOLDER_SORT_ORDER => array_map(static fn (int $sortOrder): string => (string)$sortOrder, range(static::FIRST_IMAGE_NUMBER, $this->getNumberOfImageColumns())),
        ];
    }

    protected function getNumberOfImageColumns(): int
    {
        /** @var string|int|null $numberOfImages */
        $numberOfImages = SpyCategoryImageSetToCategoryImageQuery::create()
            ->joinSpyCategoryImageSet()
            ->where(sprintf('%s = ?', SpyCategoryImageSetTableMap::COL_NAME), static::IMAGE_SET_NAME_DEFAULT)
            ->groupBy(SpyCategoryImageSetToCategoryImageTableMap::COL_FK_CATEGORY_IMAGE_SET)
            ->withColumn(sprintf('COUNT(%s)', SpyCategoryImageSetToCategoryImageTableMap::COL_ID_CATEGORY_IMAGE_SET_TO_CATEGORY_IMAGE), static::ALIAS_NUMBER_OF_IMAGES)
            ->select([static::ALIAS_NUMBER_OF_IMAGES])
            ->orderBy(static::ALIAS_NUMBER_OF_IMAGES, Criteria::DESC)
            ->findOne();

        return max(static::MIN_NUMBER_OF_IMAGE_COLUMNS, (int)$numberOfImages);
    }
}
