<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberOwnerReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Url\CustomerItemNumberUrlBuilderInterface;

class CustomerItemNumberReadOnlyRowMapper implements CustomerItemNumberReadOnlyRowMapperInterface
{
    public function __construct(
        protected CustomerItemNumberOwnerReaderInterface $customerItemNumberOwnerReader,
        protected ProductFacadeInterface $productFacade,
        protected CustomerItemNumberUrlBuilderInterface $customerItemNumberUrlBuilder,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return list<array{label: string, value: string, url: string|null}>
     */
    public function mapCustomerItemNumberToReadOnlyRows(CustomerItemNumberTransfer $customerItemNumberTransfer): array
    {
        $readOnlyRows = [];
        $idCompany = $customerItemNumberTransfer->getIdCompany();

        if ($idCompany !== null) {
            $readOnlyRows[] = $this->createReadOnlyRow(
                CustomerItemNumberForm::LABEL_COMPANY,
                $this->customerItemNumberOwnerReader->findCompanyName($idCompany),
                $this->customerItemNumberUrlBuilder->buildCompanyUrl($idCompany),
            );
        }

        $idCompanyBusinessUnit = $customerItemNumberTransfer->getIdCompanyBusinessUnit();

        if ($idCompanyBusinessUnit !== null) {
            $readOnlyRows[] = $this->createReadOnlyRow(
                CustomerItemNumberForm::LABEL_BUSINESS_UNIT,
                $this->customerItemNumberOwnerReader->findBusinessUnitName($idCompanyBusinessUnit),
                $this->customerItemNumberUrlBuilder->buildBusinessUnitUrl($idCompanyBusinessUnit),
            );
        }

        $idCustomer = $customerItemNumberTransfer->getIdCustomer();

        if ($idCustomer !== null) {
            $readOnlyRows[] = $this->createReadOnlyRow(
                CustomerItemNumberForm::LABEL_CUSTOMER,
                $this->customerItemNumberOwnerReader->findCustomerName($idCustomer),
                $this->customerItemNumberUrlBuilder->buildCustomerUrl($idCustomer),
            );
        }

        $readOnlyRows[] = $this->createReadOnlyRow(
            CustomerItemNumberForm::LABEL_PRODUCT,
            $customerItemNumberTransfer->getSku(),
            $this->findProductUrl($customerItemNumberTransfer),
        );

        return $readOnlyRows;
    }

    /**
     * The product page addresses the concrete product through its abstract, which the stored item number does
     * not carry. An item number that names no concrete product, or a concrete product the lookup does not
     * answer for, gets no link. The row itself stays: the product is half of what the item number identifies,
     * and an edit page that names no product tells the operator nothing about what they are editing.
     */
    protected function findProductUrl(CustomerItemNumberTransfer $customerItemNumberTransfer): ?string
    {
        $idProductConcrete = $customerItemNumberTransfer->getIdProductConcrete();

        if ($idProductConcrete === null) {
            return null;
        }

        $idProductAbstract = $this->productFacade->findProductAbstractIdByConcreteId($idProductConcrete);

        if ($idProductAbstract === null) {
            return null;
        }

        return $this->customerItemNumberUrlBuilder->buildProductUrl($idProductAbstract, $idProductConcrete);
    }

    /**
     * @return array{label: string, value: string, url: string|null}
     */
    protected function createReadOnlyRow(string $label, ?string $value, ?string $url): array
    {
        return [
            'label' => $label,
            'value' => (string)$value,
            'url' => $url,
        ];
    }
}
