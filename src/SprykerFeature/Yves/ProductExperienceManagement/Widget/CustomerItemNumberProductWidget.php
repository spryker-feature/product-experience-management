<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Widget;

use Generated\Shared\Transfer\ProductViewTransfer;
use Spryker\Yves\Kernel\Widget\AbstractWidget;
use SprykerFeature\Yves\ProductExperienceManagement\Controller\CustomerItemNumberController;

/**
 * @method \SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberProductWidget extends AbstractWidget
{
    protected const string PARAMETER_CUSTOMER_ITEM_NUMBER = 'customerItemNumber';

    protected const string PARAMETER_ID_PRODUCT_CONCRETE = 'idProductConcrete';

    protected const string PARAMETER_IS_COMPANY_USER = 'isCompanyUser';

    protected const string PARAMETER_CSRF_TOKEN_ID = 'csrfTokenId';

    public function __construct(ProductViewTransfer $productViewTransfer)
    {
        $this->addParameter(
            static::PARAMETER_CUSTOMER_ITEM_NUMBER,
            $this->getFactory()->createCustomerItemNumberReader()->findCustomerItemNumber($productViewTransfer),
        );
        $this->addParameter(static::PARAMETER_ID_PRODUCT_CONCRETE, $productViewTransfer->getIdProductConcrete());
        $this->addParameter(static::PARAMETER_IS_COMPANY_USER, $this->getFactory()->getCompanyUserClient()->findCompanyUser() !== null);
        $this->addParameter(static::PARAMETER_CSRF_TOKEN_ID, CustomerItemNumberController::CSRF_TOKEN_ID_SAVE);
    }

    public static function getName(): string
    {
        return 'CustomerItemNumberProductWidget';
    }

    public static function getTemplate(): string
    {
        return '@ProductExperienceManagement/views/customer-item-number-product/customer-item-number-product.twig';
    }
}
