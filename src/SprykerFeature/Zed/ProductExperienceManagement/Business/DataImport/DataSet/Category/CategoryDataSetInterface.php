<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\DataImport\DataSet\Category;

interface CategoryDataSetInterface
{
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

    public const string COLUMN_PREFIX_NAME = 'name';

    public const string IMAGE_LOCALE_DEFAULT = 'default';

    public const string IMAGE_SIZE_SMALL = 'small';

    public const string IMAGE_SIZE_LARGE = 'large';

    public const array FLAG_COLUMNS = [
        self::COLUMN_IS_ACTIVE,
        self::COLUMN_IS_IN_MENU,
        self::COLUMN_IS_CLICKABLE,
        self::COLUMN_IS_SEARCHABLE,
    ];

    public const string FLAG_TRUE = 'yes';

    public const string FLAG_FALSE = 'no';

    public const string VALID_ROW_KEY_CATEGORY_KEY = 'categoryKey';

    public const string VALID_ROW_KEY_IS_ROOT = 'isRoot';

    public const string VALID_ROW_KEY_STORES = 'stores';

    public const string VALID_ROW_KEY_PARENT = 'parent';

    public const string VALID_ROW_KEY_ID_PARENT_NODE = 'idParentNode';

    public const string VALID_ROW_KEY_NAMES = 'names';
}
