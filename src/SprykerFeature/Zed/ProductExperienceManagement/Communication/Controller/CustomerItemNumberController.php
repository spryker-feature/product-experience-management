<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller;

use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberConditionsTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractController;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm;
use Symfony\Component\Form\ClickableInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory getFactory()
 * @method \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementFacadeInterface getFacade()
 */
class CustomerItemNumberController extends AbstractController
{
    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::indexAction()
     */
    protected const string REDIRECT_URL_INDEX = '/product-experience-management/customer-item-number';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::createAction()
     */
    protected const string REDIRECT_URL_CREATE = '/product-experience-management/customer-item-number/create';

    /**
     * Public because the table builds the edit, activate and deactivate links of each row, and those links
     * have to name the item number under the same key this controller reads.
     */
    public const string PARAM_ID_CUSTOMER_ITEM_NUMBER = 'id-customer-item-number';

    protected const string MESSAGE_CSRF_TOKEN_INVALID = 'The form is no longer valid. Open the page again and retry.';

    protected const string MESSAGE_ID_CUSTOMER_ITEM_NUMBER_MISSING = 'The item number to change was not named.';

    protected const string MESSAGE_ACTIVATE_SUCCESS = 'The item number is now active.';

    protected const string MESSAGE_DEACTIVATE_SUCCESS = 'The item number is now inactive.';

    protected const string MESSAGE_CREATE_SUCCESS = 'The item number was created.';

    protected const string MESSAGE_UPDATE_SUCCESS = 'The item number was updated.';

    protected const string MESSAGE_REPLACED_SUCCESS = 'The product already had the item number %previousItemNumber%. The record was updated.';

    protected const string PARAMETER_PREVIOUS_ITEM_NUMBER = '%previousItemNumber%';

    protected const string MESSAGE_NOT_FOUND = SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND;

    protected const string MESSAGE_FILTER_REJECTED = 'The filter is no longer valid. Open the page again and set it anew.';

    /**
     * The keys DataTables reads from the response of the table action, mirroring the ones
     * `AbstractTable::fetchData()` returns, plus `error`, which DataTables renders instead of the rows.
     *
     * @uses \Spryker\Zed\Gui\Communication\Table\AbstractTable::fetchData()
     */
    protected const string KEY_TABLE_DRAW = 'draw';

    protected const string KEY_TABLE_RECORDS_TOTAL = 'recordsTotal';

    protected const string KEY_TABLE_RECORDS_FILTERED = 'recordsFiltered';

    protected const string KEY_TABLE_DATA = 'data';

    protected const string KEY_TABLE_ERROR = 'error';

    protected const string PARAMETER_DRAW = 'draw';

    /**
     * Read by `assets/Zed/js/spryker-zed-product-experience-management-customer-item-number.entry.js`.
     */
    protected const string KEY_REPLACEMENT_HINT_SEGMENTS = 'replacementHintSegments';

    /**
     * @return array<string, mixed>
     */
    public function indexAction(Request $request): array
    {
        $customerItemNumberTableFilterForm = $this->getFactory()
            ->createCustomerItemNumberTableFilterForm($request)
            ->handleRequest($request);

        $customerItemNumberTable = $this->getFactory()->createCustomerItemNumberTable(
            $this->createCustomerItemNumberConditionsTransfer($customerItemNumberTableFilterForm),
        );

        return $this->viewResponse([
            'customerItemNumberTable' => $customerItemNumberTable->render(),
            'customerItemNumberTableFilterForm' => $customerItemNumberTableFilterForm->createView(),
        ]);
    }

    /**
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|array<string, mixed>
     */
    public function createAction(Request $request): RedirectResponse|array
    {
        $customerItemNumberForm = $this->getFactory()
            ->createCustomerItemNumberForm($request)
            ->handleRequest($request);

        if (!$customerItemNumberForm->isSubmitted() || !$customerItemNumberForm->isValid()) {
            return $this->createCreateViewResponse($customerItemNumberForm);
        }

        $customerItemNumberTransfer = $customerItemNumberForm->getData();
        $existingCustomerItemNumberTransfer = $this->getFactory()
            ->createCustomerItemNumberReader()
            ->findOwnerCustomerItemNumberOfProduct($customerItemNumberTransfer);

        $customerItemNumberCollectionResponseTransfer = $this->getFacade()->saveCustomerItemNumberCollection(
            (new CustomerItemNumberCollectionRequestTransfer())
                ->addCustomerItemNumber(
                    $this->getFactory()
                        ->createCustomerItemNumberLastChangeExpander()
                        ->expand($customerItemNumberTransfer),
                )
                ->setIsTransactional(true),
        );

        if ($customerItemNumberCollectionResponseTransfer->getErrors()->count() === 0) {
            $this->addSaveSuccessMessage($existingCustomerItemNumberTransfer);

            return $this->redirectResponse($this->resolveCreateRedirectUrl($customerItemNumberForm));
        }

        $this->addResponseErrorsToForm($customerItemNumberForm, $customerItemNumberCollectionResponseTransfer);

        return $this->createCreateViewResponse($customerItemNumberForm);
    }

    /**
     * The hint is rendered server-side too, so a form that comes back carries it without JavaScript.
     *
     * @return array<string, mixed>
     */
    protected function createCreateViewResponse(FormInterface $customerItemNumberForm): array
    {
        return $this->viewResponse([
            'customerItemNumberForm' => $customerItemNumberForm->createView(),
            'customerItemNumberReplacementHintSegments' => $this->getFactory()
                ->createCustomerItemNumberReplacementHintReader()
                ->findHintSegments($customerItemNumberForm->getData()),
        ]);
    }

    public function replacementHintAction(Request $request): JsonResponse
    {
        $customerItemNumberTransfer = $this->getFactory()
            ->createCustomerItemNumberFormDataProvider()
            ->createSubmittedCustomerItemNumber($request->query->all(CustomerItemNumberForm::BLOCK_PREFIX));

        return $this->jsonResponse([
            static::KEY_REPLACEMENT_HINT_SEGMENTS => $this->getFactory()
                ->createCustomerItemNumberReplacementHintReader()
                ->findHintSegments($customerItemNumberTransfer),
        ]);
    }

    /**
     * "Save and add another" keeps the operator on an empty create page, so a run of numbers is entered
     * without returning to the list between them.
     */
    protected function resolveCreateRedirectUrl(FormInterface $customerItemNumberForm): string
    {
        $saveAndAddAnotherButton = $customerItemNumberForm->get(CustomerItemNumberForm::BUTTON_SAVE_AND_ADD_ANOTHER);

        if ($saveAndAddAnotherButton instanceof ClickableInterface && $saveAndAddAnotherButton->isClicked()) {
            return static::REDIRECT_URL_CREATE;
        }

        return static::REDIRECT_URL_INDEX;
    }

    /**
     * The create page saves a product the owner already has a number for by renaming that record, so the
     * answer names the number it replaced instead of reporting a create that did not happen.
     */
    protected function addSaveSuccessMessage(?CustomerItemNumberTransfer $existingCustomerItemNumberTransfer): void
    {
        if ($existingCustomerItemNumberTransfer === null) {
            $this->addSuccessMessage(static::MESSAGE_CREATE_SUCCESS);

            return;
        }

        $this->addSuccessMessage(static::MESSAGE_REPLACED_SUCCESS, [
            static::PARAMETER_PREVIOUS_ITEM_NUMBER => $existingCustomerItemNumberTransfer->getItemNumber(),
        ]);
    }

    /**
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|array<string, mixed>
     */
    public function editAction(Request $request): RedirectResponse|array
    {
        $idCustomerItemNumber = $this->findIdCustomerItemNumber($request);
        $customerItemNumberTransfer = $idCustomerItemNumber === null
            ? null
            : $this->getFactory()->createCustomerItemNumberReader()->findCustomerItemNumber($idCustomerItemNumber);

        if ($customerItemNumberTransfer === null) {
            $this->addErrorMessage(static::MESSAGE_NOT_FOUND);

            return $this->redirectResponse(static::REDIRECT_URL_INDEX);
        }

        $customerItemNumberForm = $this->getFactory()
            ->createCustomerItemNumberEditForm($customerItemNumberTransfer)
            ->handleRequest($request);

        if (!$customerItemNumberForm->isSubmitted() || !$customerItemNumberForm->isValid()) {
            return $this->createEditViewResponse($customerItemNumberForm, $customerItemNumberTransfer);
        }

        $customerItemNumberCollectionResponseTransfer = $this->getFactory()
            ->createCustomerItemNumberStatusUpdater()
            ->update($customerItemNumberForm->getData());

        if ($customerItemNumberCollectionResponseTransfer->getErrors()->count() === 0) {
            $this->addSuccessMessage(static::MESSAGE_UPDATE_SUCCESS);

            return $this->redirectResponse(static::REDIRECT_URL_INDEX);
        }

        $this->addResponseErrorsToForm($customerItemNumberForm, $customerItemNumberCollectionResponseTransfer);

        return $this->createEditViewResponse($customerItemNumberForm, $customerItemNumberTransfer);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createEditViewResponse(
        FormInterface $customerItemNumberForm,
        CustomerItemNumberTransfer $customerItemNumberTransfer,
    ): array {
        return $this->viewResponse([
            'customerItemNumberForm' => $customerItemNumberForm->createView(),
            'customerItemNumberReadOnlyRows' => $this->getFactory()
                ->createCustomerItemNumberReadOnlyRowMapper()
                ->mapCustomerItemNumberToReadOnlyRows($customerItemNumberTransfer),
        ]);
    }

    /**
     * The owner, the item number and the product are checked together against what is stored, so the answer
     * belongs to the form as a whole and not to one field. The message of the business layer is a glossary
     * key and is passed on as one: the Gui form theme renders a form error as
     * `error.message | trans(error.messageParameters)`, the same way the flash messages of the status change
     * are rendered. Translating here instead would hand that filter a finished sentence to translate again.
     */
    protected function addResponseErrorsToForm(
        FormInterface $customerItemNumberForm,
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
    ): void {
        foreach ($customerItemNumberCollectionResponseTransfer->getErrors() as $errorTransfer) {
            $customerItemNumberForm->addError(
                new FormError($errorTransfer->getMessageOrFail(), null, $errorTransfer->getParameters()),
            );
        }
    }

    public function tableAction(Request $request): JsonResponse
    {
        $customerItemNumberTableFilterForm = $this->getFactory()
            ->createCustomerItemNumberTableFilterForm($request)
            ->handleRequest($request);

        if ($customerItemNumberTableFilterForm->isSubmitted() && !$customerItemNumberTableFilterForm->isValid()) {
            return $this->jsonResponse($this->createRejectedFilterTableData($request));
        }

        $customerItemNumberTable = $this->getFactory()->createCustomerItemNumberTable(
            $this->createCustomerItemNumberConditionsTransfer($customerItemNumberTableFilterForm),
        );

        return $this->jsonResponse($customerItemNumberTable->fetchData());
    }

    /**
     * A filter the form rejects is not the same as no filter. Falling back to an empty conditions transfer
     * would answer a narrowing request with every row of every company, which reads exactly like a filter
     * that matched everything. The table is left empty instead and the reason is named, so the operator
     * knows the list they are looking at is not an answer to what they asked.
     *
     * @return array<string, mixed>
     */
    protected function createRejectedFilterTableData(Request $request): array
    {
        return [
            static::KEY_TABLE_DRAW => $request->query->getInt(static::PARAMETER_DRAW, 1),
            static::KEY_TABLE_RECORDS_TOTAL => 0,
            static::KEY_TABLE_RECORDS_FILTERED => 0,
            static::KEY_TABLE_DATA => [],
            static::KEY_TABLE_ERROR => $this->getFactory()
                ->getTranslatorFacade()
                ->trans(static::MESSAGE_FILTER_REJECTED),
        ];
    }

    protected function createCustomerItemNumberConditionsTransfer(
        FormInterface $customerItemNumberTableFilterForm
    ): CustomerItemNumberConditionsTransfer {
        if (!$customerItemNumberTableFilterForm->isSubmitted()) {
            return new CustomerItemNumberConditionsTransfer();
        }

        return $customerItemNumberTableFilterForm->getData() ?? new CustomerItemNumberConditionsTransfer();
    }

    public function activateAction(Request $request): RedirectResponse
    {
        $idCustomerItemNumber = $this->resolveSubmittedIdCustomerItemNumber($request);

        if ($idCustomerItemNumber === null) {
            return $this->redirectResponse(static::REDIRECT_URL_INDEX);
        }

        return $this->respondToStatusChange(
            $this->getFactory()->createCustomerItemNumberStatusUpdater()->activate($idCustomerItemNumber),
            static::MESSAGE_ACTIVATE_SUCCESS,
        );
    }

    public function deactivateAction(Request $request): RedirectResponse
    {
        $idCustomerItemNumber = $this->resolveSubmittedIdCustomerItemNumber($request);

        if ($idCustomerItemNumber === null) {
            return $this->redirectResponse(static::REDIRECT_URL_INDEX);
        }

        return $this->respondToStatusChange(
            $this->getFactory()->createCustomerItemNumberStatusUpdater()->deactivate($idCustomerItemNumber),
            static::MESSAGE_DEACTIVATE_SUCCESS,
        );
    }

    protected function resolveSubmittedIdCustomerItemNumber(Request $request): ?int
    {
        $customerItemNumberStatusForm = $this->getFactory()
            ->createCustomerItemNumberStatusForm()
            ->handleRequest($request);

        if (!$customerItemNumberStatusForm->isSubmitted() || !$customerItemNumberStatusForm->isValid()) {
            $this->addErrorMessage(static::MESSAGE_CSRF_TOKEN_INVALID);

            return null;
        }

        $idCustomerItemNumber = $this->findIdCustomerItemNumber($request);

        if ($idCustomerItemNumber === null) {
            $this->addErrorMessage(static::MESSAGE_ID_CUSTOMER_ITEM_NUMBER_MISSING);
        }

        return $idCustomerItemNumber;
    }

    /**
     * A bookmarked or truncated edit link carries no item number, and `castId()` answers a missing, zero or
     * non-numeric value with an exception. The pages report it as a missing record instead. Only a plain
     * run of digits names a record: `is_numeric()` would also accept `1.5` and `1e3`, and the cast would
     * then open record 1 for a link that names no record at all.
     */
    protected function findIdCustomerItemNumber(Request $request): ?int
    {
        $idCustomerItemNumber = $request->query->get(static::PARAM_ID_CUSTOMER_ITEM_NUMBER);

        if (!is_string($idCustomerItemNumber) || !ctype_digit($idCustomerItemNumber)) {
            return null;
        }

        if ((int)$idCustomerItemNumber === 0) {
            return null;
        }

        return $this->castId($idCustomerItemNumber);
    }

    protected function respondToStatusChange(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        string $successMessage
    ): RedirectResponse {
        $errorTransfers = $customerItemNumberCollectionResponseTransfer->getErrors();

        if (count($errorTransfers) === 0) {
            $this->addSuccessMessage($successMessage);

            return $this->redirectResponse(static::REDIRECT_URL_INDEX);
        }

        foreach ($errorTransfers as $errorTransfer) {
            $this->addErrorMessage((string)$errorTransfer->getMessage(), $errorTransfer->getParameters());
        }

        return $this->redirectResponse(static::REDIRECT_URL_INDEX);
    }
}
