<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Yves\ProductExperienceManagement\Controller;

use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Spryker\Yves\Kernel\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * @method \SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberController extends AbstractController
{
    public const string CSRF_TOKEN_ID_SAVE = 'customer-item-number-save';

    protected const string REQUEST_PARAMETER_CSRF_TOKEN = '_token';

    protected const string REQUEST_PARAMETER_ID_PRODUCT_CONCRETE = 'idProductConcrete';

    protected const string REQUEST_PARAMETER_ITEM_NUMBER = 'itemNumber';

    protected const string RESPONSE_KEY_IS_SUCCESSFUL = 'isSuccessful';

    protected const string RESPONSE_KEY_ITEM_NUMBER = 'itemNumber';

    protected const string RESPONSE_KEY_ERRORS = 'errors';

    public function saveAction(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid($request)) {
            return $this->jsonResponse([], Response::HTTP_FORBIDDEN);
        }

        $idProductConcrete = filter_var(
            $this->findRequestParameter($request, static::REQUEST_PARAMETER_ID_PRODUCT_CONCRETE),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );
        $itemNumber = $this->findRequestParameter($request, static::REQUEST_PARAMETER_ITEM_NUMBER);

        if ($idProductConcrete === false || !is_string($itemNumber)) {
            return $this->jsonResponse([], Response::HTTP_BAD_REQUEST);
        }

        $itemNumber = trim($itemNumber);
        $customerItemNumberCollectionResponseTransfer = $this->getFactory()
            ->createCustomerItemNumberWriter()
            ->saveCustomerItemNumber($idProductConcrete, $itemNumber);

        return $this->jsonResponse($this->createResponseData($customerItemNumberCollectionResponseTransfer, $itemNumber));
    }

    public function deleteAction(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid($request)) {
            return $this->jsonResponse([], Response::HTTP_FORBIDDEN);
        }

        $idProductConcrete = filter_var(
            $this->findRequestParameter($request, static::REQUEST_PARAMETER_ID_PRODUCT_CONCRETE),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        if ($idProductConcrete === false) {
            return $this->jsonResponse([], Response::HTTP_BAD_REQUEST);
        }

        $customerItemNumberCollectionResponseTransfer = $this->getFactory()
            ->createCustomerItemNumberWriter()
            ->deleteCustomerItemNumber($idProductConcrete);

        return $this->jsonResponse([
            static::RESPONSE_KEY_IS_SUCCESSFUL => $customerItemNumberCollectionResponseTransfer->getErrors()->count() === 0,
            static::RESPONSE_KEY_ERRORS => $this->getFactory()
                ->createCustomerItemNumberErrorMessageTranslator()
                ->translateErrors($customerItemNumberCollectionResponseTransfer->getErrors()),
        ]);
    }

    protected function isCsrfTokenValid(Request $request): bool
    {
        $token = $this->findRequestParameter($request, static::REQUEST_PARAMETER_CSRF_TOKEN);

        if (!is_string($token)) {
            return false;
        }

        return $this->getFactory()
            ->getCsrfTokenManager()
            ->isTokenValid(new CsrfToken(static::CSRF_TOKEN_ID_SAVE, $token));
    }

    protected function findRequestParameter(Request $request, string $parameterName): mixed
    {
        // InputBag::get() throws for a non-scalar value. Reading all() lets the action answer with HTTP 400 instead.
        return $request->request->all()[$parameterName] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function createResponseData(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        string $itemNumber,
    ): array {
        $savedItemNumber = $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->getIterator()->current()?->getItemNumber();

        return [
            static::RESPONSE_KEY_IS_SUCCESSFUL => $customerItemNumberCollectionResponseTransfer->getErrors()->count() === 0,
            static::RESPONSE_KEY_ITEM_NUMBER => $savedItemNumber ?? $itemNumber,
            static::RESPONSE_KEY_ERRORS => $this->getFactory()
                ->createCustomerItemNumberErrorMessageTranslator()
                ->translateErrors($customerItemNumberCollectionResponseTransfer->getErrors()),
        ];
    }
}
