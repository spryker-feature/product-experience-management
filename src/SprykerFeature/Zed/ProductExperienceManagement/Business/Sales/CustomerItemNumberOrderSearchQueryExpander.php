<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\Sales;

use Generated\Shared\Transfer\QueryJoinCollectionTransfer;
use Generated\Shared\Transfer\QueryJoinTransfer;
use Generated\Shared\Transfer\QueryWhereConditionTransfer;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;

class CustomerItemNumberOrderSearchQueryExpander implements CustomerItemNumberOrderSearchQueryExpanderInterface
{
    /**
     * @uses \Orm\Zed\Sales\Persistence\Map\SpySalesOrderItemTableMap::COL_CUSTOMER_ITEM_NUMBER
     */
    protected const string COLUMN_CUSTOMER_ITEM_NUMBER = 'spy_sales_order_item.customer_item_number';

    /**
     * The Propel relation of `spy_sales_order` to `spy_sales_order_item`, as `SpySalesOrderQuery::leftJoinItem()` joins it.
     */
    protected const string RELATION_ITEM = 'Item';

    /**
     * @param array<\Generated\Shared\Transfer\FilterFieldTransfer> $filterFieldTransfers
     */
    public function isApplicable(array $filterFieldTransfers): bool
    {
        foreach ($filterFieldTransfers as $filterFieldTransfer) {
            if ($filterFieldTransfer->getType() === ProductExperienceManagementConfig::ORDER_SEARCH_TYPE_CUSTOMER_ITEM_NUMBER) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<\Generated\Shared\Transfer\FilterFieldTransfer> $filterFieldTransfers
     */
    public function expandQueryJoinCollection(
        array $filterFieldTransfers,
        QueryJoinCollectionTransfer $queryJoinCollectionTransfer,
    ): QueryJoinCollectionTransfer {
        foreach ($filterFieldTransfers as $filterFieldTransfer) {
            if ($filterFieldTransfer->getType() !== ProductExperienceManagementConfig::ORDER_SEARCH_TYPE_CUSTOMER_ITEM_NUMBER) {
                continue;
            }

            $queryJoinCollectionTransfer->addQueryJoin(
                $this->createCustomerItemNumberQueryJoin($filterFieldTransfer->getValueOrFail()),
            );
        }

        return $queryJoinCollectionTransfer;
    }

    protected function createCustomerItemNumberQueryJoin(string $customerItemNumber): QueryJoinTransfer
    {
        $queryWhereConditionTransfer = (new QueryWhereConditionTransfer())
            ->setColumn(static::COLUMN_CUSTOMER_ITEM_NUMBER)
            ->setValue($customerItemNumber);

        return (new QueryJoinTransfer())
            ->setRelation(static::RELATION_ITEM)
            ->addQueryWhereCondition($queryWhereConditionTransfer);
    }
}
