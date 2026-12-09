<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\DataImport\OwnerResolver;

use Generated\Shared\Transfer\CustomerItemNumberOwnerTransfer;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;

interface CustomerItemNumberImportOwnerResolverInterface
{
    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\EntityNotFoundException
     */
    public function resolveOwner(DataSetInterface $dataSet): CustomerItemNumberOwnerTransfer;
}
