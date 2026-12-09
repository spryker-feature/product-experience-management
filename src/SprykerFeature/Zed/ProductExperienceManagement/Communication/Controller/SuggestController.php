<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller;

use Generated\Shared\Transfer\CompanyUserCriteriaFilterTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\FilterTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 */
class SuggestController extends AbstractController
{
    protected const string PARAM_TERM = 'term';

    public const string PARAM_ID_COMPANY = 'idCompany';

    protected const string KEY_RESULTS = 'results';

    protected const string KEY_ID = 'id';

    protected const string KEY_TEXT = 'text';

    protected const string FORMAT_PRODUCT_SUGGESTION = '%s (sku: %s)';

    public const int MINIMUM_TERM_LENGTH = 2;

    protected const int CUSTOMER_SUGGESTION_LIMIT = 20;

    public function productConcreteAction(Request $request): JsonResponse
    {
        $term = $this->getTerm($request);

        if (mb_strlen($term) < static::MINIMUM_TERM_LENGTH) {
            return $this->jsonResponse([static::KEY_RESULTS => []]);
        }

        $productNamesIndexedBySku = $this->getFactory()
            ->getProductFacade()
            ->suggestProductConcrete($term);

        $suggestions = [];

        foreach ($productNamesIndexedBySku as $sku => $productName) {
            $suggestions[] = [
                static::KEY_ID => $sku,
                static::KEY_TEXT => sprintf(static::FORMAT_PRODUCT_SUGGESTION, $productName, $sku),
            ];
        }

        return $this->jsonResponse([static::KEY_RESULTS => $suggestions]);
    }

    /**
     * One customer holds one company user per business unit, so a customer who belongs to several business
     * units of the company is read once per company user. The suggestions are keyed by the customer to offer
     * that customer once: the dropdown names a customer, and two identical entries give the operator nothing
     * to choose between. The limit counts company users, so such a company offers fewer suggestions than the
     * limit, which an operator narrows by typing.
     */
    public function companyCustomerAction(Request $request): JsonResponse
    {
        $idCompany = $request->query->getInt(static::PARAM_ID_COMPANY);
        $term = $this->getTerm($request);

        if ($idCompany <= 0 || mb_strlen($term) < static::MINIMUM_TERM_LENGTH) {
            return $this->jsonResponse([static::KEY_RESULTS => []]);
        }

        $companyUserCollectionTransfer = $this->getFactory()
            ->getCompanyUserFacade()
            ->getCompanyUserCollection($this->createCompanyUserCriteriaFilterTransfer($idCompany, $term));

        $suggestions = [];

        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            $customerTransfer = $companyUserTransfer->getCustomer();

            if ($customerTransfer === null) {
                continue;
            }

            $idCustomer = $customerTransfer->getIdCustomerOrFail();

            $suggestions[$idCustomer] = [
                static::KEY_ID => $idCustomer,
                static::KEY_TEXT => $this->formatCustomerSuggestion($customerTransfer),
            ];
        }

        return $this->jsonResponse([static::KEY_RESULTS => array_values($suggestions)]);
    }

    /**
     * Searches the term against the name AND the email, because the suggestion shows both and an operator who
     * reads an email in the list expects to be able to type it. `customerName` matches the two name columns
     * only, so it would leave the email of the suggestion unsearchable.
     */
    protected function createCompanyUserCriteriaFilterTransfer(
        int $idCompany,
        string $term,
    ): CompanyUserCriteriaFilterTransfer {
        return (new CompanyUserCriteriaFilterTransfer())
            ->setIdCompany($idCompany)
            ->setIsActive(true)
            ->setSearchTerm($term)
            ->setFilter((new FilterTransfer())->setLimit(static::CUSTOMER_SUGGESTION_LIMIT));
    }

    protected function formatCustomerSuggestion(CustomerTransfer $customerTransfer): string
    {
        return $this->getFactory()->createCustomerNameFormatter()->format(
            $customerTransfer->getFirstName(),
            $customerTransfer->getLastName(),
            $customerTransfer->getEmail(),
        );
    }

    protected function getTerm(Request $request): string
    {
        return trim((string)$request->query->get(static::PARAM_TERM, ''));
    }
}
