<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\DataSet;

interface CustomerItemNumberDataSetInterface
{
    public const string IMPORT_TYPE = 'customer-item-number';

    public const string COLUMN_OWNER = 'owner';

    public const string COLUMN_COMPANY_KEY = 'company_key';

    public const string COLUMN_CONCRETE_SKU = 'concrete_sku';

    public const string COLUMN_CUSTOMER_ITEM_NUMBER = 'customer_item_number';

    public const string KEY_ID_COMPANY = 'id_company';

    public const string KEY_ID_COMPANY_BUSINESS_UNIT = 'id_company_business_unit';

    public const string KEY_ID_CUSTOMER = 'id_customer';

    public const string KEY_ID_PRODUCT_CONCRETE = 'id_product_concrete';
}
