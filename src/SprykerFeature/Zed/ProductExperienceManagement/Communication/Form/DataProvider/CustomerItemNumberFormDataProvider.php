<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\DataProvider;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\Product\Business\ProductFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\CustomerItemNumberLabel;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberOwnerReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementConfig;
use Symfony\Component\HttpFoundation\Request;

class CustomerItemNumberFormDataProvider
{
    public const string OPTION_OWNER_LEVEL = 'owner_level';

    public const string OPTION_COMPANY_CHOICES = 'company_choices';

    public const string OPTION_BUSINESS_UNIT_CHOICES = 'business_unit_choices';

    public const string OPTION_CUSTOMER_CHOICES = 'customer_choices';

    public const string OPTION_PRODUCT_CHOICES = 'product_choices';

    public const string OPTION_STATUS_CHOICES = 'status_choices';

    public function __construct(
        protected ProductExperienceManagementConfig $productExperienceManagementConfig,
        protected CustomerItemNumberOwnerReaderInterface $customerItemNumberOwnerReader,
        protected ProductFacadeInterface $productFacade,
    ) {
    }

    public function getData(): CustomerItemNumberTransfer
    {
        return (new CustomerItemNumberTransfer())->setIsActive(true);
    }

    /**
     * @return array<string, mixed>
     */
    public function getCreateOptions(Request $request): array
    {
        $currentCustomerItemNumberTransfer = $this->createCurrentCustomerItemNumber(
            $request->request->all(CustomerItemNumberForm::BLOCK_PREFIX),
            null,
        );

        $companyName = $this->customerItemNumberOwnerReader->findCompanyName(
            $currentCustomerItemNumberTransfer->getIdCompany(),
        );
        $businessUnitName = $this->customerItemNumberOwnerReader->findBusinessUnitName(
            $currentCustomerItemNumberTransfer->getIdCompanyBusinessUnit(),
        );
        $customerName = $this->customerItemNumberOwnerReader->findCustomerName(
            $currentCustomerItemNumberTransfer->getIdCustomer(),
        );

        return [
            static::OPTION_OWNER_LEVEL => $this->productExperienceManagementConfig->getCustomerItemNumberOwnerLevel(),
            static::OPTION_COMPANY_CHOICES => $this->createOwnerChoice(
                $companyName,
                $currentCustomerItemNumberTransfer->getIdCompany(),
            ),
            static::OPTION_BUSINESS_UNIT_CHOICES => $this->createOwnerChoice(
                $businessUnitName,
                $currentCustomerItemNumberTransfer->getIdCompanyBusinessUnit(),
            ),
            static::OPTION_CUSTOMER_CHOICES => $this->createOwnerChoice(
                $customerName,
                $currentCustomerItemNumberTransfer->getIdCustomer(),
            ),
            static::OPTION_PRODUCT_CHOICES => $this->getProductChoices($currentCustomerItemNumberTransfer->getSku()),
            static::OPTION_STATUS_CHOICES => $this->getStatusChoices(),
        ];
    }

    /**
     * @param array<mixed> $submittedCustomerItemNumber
     */
    public function createSubmittedCustomerItemNumber(array $submittedCustomerItemNumber): CustomerItemNumberTransfer
    {
        return $this->createCurrentCustomerItemNumber($submittedCustomerItemNumber, null);
    }

    /**
     * The edit page cannot change the owner or the product, so `CustomerItemNumberUpdateForm` renders the
     * status alone. Reading the companies, the business units, the customers and the products for it would
     * build four choice lists that form then deletes.
     *
     * @return array<string, mixed>
     */
    public function getUpdateOptions(): array
    {
        return [static::OPTION_STATUS_CHOICES => $this->getStatusChoices()];
    }

    /**
     * An autocomplete carries the one option the operator picked, so the choice list holds the current owner
     * and nothing else.
     *
     * @return array<string, int>
     */
    protected function createOwnerChoice(?string $ownerName, ?int $idOwner): array
    {
        if ($ownerName === null || $idOwner === null) {
            return [];
        }

        return [$ownerName => $idOwner];
    }

    /**
     * @return array<string, string>
     */
    protected function getProductChoices(?string $sku): array
    {
        if ($sku === null) {
            return [];
        }

        $productConcreteTransfers = $this->productFacade->findProductConcretesBySkus([$sku]);

        if ($productConcreteTransfers === []) {
            return [];
        }

        $productConcreteTransfer = reset($productConcreteTransfers);

        return [$productConcreteTransfer->getName() ?? $sku => $sku];
    }

    /**
     * The owner and the product of a stored record are not submitted, and a create form that is rendered
     * again carries only what was submitted, so the two sources are read in that order.
     *
     * @param array<mixed> $submittedCustomerItemNumber
     */
    protected function createCurrentCustomerItemNumber(
        array $submittedCustomerItemNumber,
        ?CustomerItemNumberTransfer $customerItemNumberTransfer
    ): CustomerItemNumberTransfer {
        $submittedItemNumber = $submittedCustomerItemNumber[CustomerItemNumberTransfer::ITEM_NUMBER] ?? null;

        return (new CustomerItemNumberTransfer())
            ->setIdCustomerItemNumber($customerItemNumberTransfer?->getIdCustomerItemNumber())
            ->setIdCompany(
                $this->extractId($submittedCustomerItemNumber, CustomerItemNumberTransfer::ID_COMPANY)
                    ?? $customerItemNumberTransfer?->getIdCompany(),
            )
            ->setIdCompanyBusinessUnit(
                $this->extractId($submittedCustomerItemNumber, CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT)
                    ?? $customerItemNumberTransfer?->getIdCompanyBusinessUnit(),
            )
            ->setIdCustomer(
                $this->extractId($submittedCustomerItemNumber, CustomerItemNumberTransfer::ID_CUSTOMER)
                    ?? $customerItemNumberTransfer?->getIdCustomer(),
            )
            ->setSku(
                $this->extractSku($submittedCustomerItemNumber) ?? $customerItemNumberTransfer?->getSku(),
            )
            ->setIdProductConcrete($customerItemNumberTransfer?->getIdProductConcrete())
            ->setItemNumber(is_string($submittedItemNumber) ? $submittedItemNumber : $customerItemNumberTransfer?->getItemNumber());
    }

    /**
     * @return array<string, bool>
     */
    protected function getStatusChoices(): array
    {
        return CustomerItemNumberLabel::STATUS_CHOICES;
    }

    /**
     * @param array<mixed> $submittedCustomerItemNumber
     */
    protected function extractId(array $submittedCustomerItemNumber, string $fieldName): ?int
    {
        $id = $submittedCustomerItemNumber[$fieldName] ?? null;

        if (!is_numeric($id)) {
            return null;
        }

        return (int)$id;
    }

    /**
     * @param array<mixed> $submittedCustomerItemNumber
     */
    protected function extractSku(array $submittedCustomerItemNumber): ?string
    {
        $sku = $submittedCustomerItemNumber[CustomerItemNumberTransfer::SKU] ?? null;

        if (!is_string($sku) || $sku === '') {
            return null;
        }

        return $sku;
    }
}
