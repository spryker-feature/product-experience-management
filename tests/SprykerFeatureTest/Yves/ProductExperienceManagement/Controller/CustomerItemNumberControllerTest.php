<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Yves\ProductExperienceManagement\Controller;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionDeleteRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionRequestTransfer;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use Spryker\Client\CompanyUser\CompanyUserClientInterface;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementClientInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Yves\ProductExperienceManagement\Controller\CustomerItemNumberController;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeature\Yves\ProductExperienceManagement\ProductExperienceManagementFactory;
use SprykerFeatureTest\Yves\ProductExperienceManagement\ProductExperienceManagementYvesTester;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Yves
 * @group ProductExperienceManagement
 * @group Controller
 * @group CustomerItemNumberControllerTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberControllerTest extends Unit
{
    protected const string CSRF_TOKEN_VALUE = 'valid-token';

    protected const int ID_PRODUCT_CONCRETE = 22;

    protected ProductExperienceManagementYvesTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $csrfTokenManagerMock = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManagerMock->method('isTokenValid')->willReturnCallback(
            static fn (CsrfToken $csrfToken): bool => $csrfToken->getId() === CustomerItemNumberController::CSRF_TOKEN_ID_SAVE
                && $csrfToken->getValue() === static::CSRF_TOKEN_VALUE,
        );
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::SERVICE_FORM_CSRF_PROVIDER, $csrfTokenManagerMock);

        $companyUserClientMock = $this->createMock(CompanyUserClientInterface::class);
        $companyUserClientMock->method('findCompanyUser')->willReturn((new CompanyUserTransfer())->setIdCompanyUser(11));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_COMPANY_USER, $companyUserClientMock);

        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn('en_US');
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_LOCALE, $localeClientMock);

        $glossaryStorageClientMock = $this->createMock(GlossaryStorageClientInterface::class);
        $glossaryStorageClientMock->method('translate')->willReturnCallback(static fn (string $glossaryKey): string => sprintf('translated:%s', $glossaryKey));
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_GLOSSARY_STORAGE, $glossaryStorageClientMock);
    }

    public function testSaveActionReturnsTheSavedItemNumber(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient(
            $this->once(),
            (new CustomerItemNumberCollectionResponseTransfer())->addCustomerItemNumber((new CustomerItemNumberTransfer())->setItemNumber('PDP-1')),
        );

        // Act
        $jsonResponse = $this->createController()->saveAction($this->createRequest(static::CSRF_TOKEN_VALUE, (string)static::ID_PRODUCT_CONCRETE, ' PDP-1 '));

        // Assert
        $this->assertSame(Response::HTTP_OK, $jsonResponse->getStatusCode());
        $this->assertSame(['isSuccessful' => true, 'itemNumber' => 'PDP-1', 'errors' => []], $this->decode($jsonResponse));
    }

    public function testSaveActionReturnsTheTranslatedErrors(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient(
            $this->once(),
            (new CustomerItemNumberCollectionResponseTransfer())->addError(
                (new ErrorTransfer())->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_DUPLICATE),
            ),
        );

        // Act
        $jsonResponse = $this->createController()->saveAction($this->createRequest(static::CSRF_TOKEN_VALUE, (string)static::ID_PRODUCT_CONCRETE, 'TAKEN-1'));

        // Assert
        $this->assertSame(Response::HTTP_OK, $jsonResponse->getStatusCode());
        $this->assertSame(
            [
                'isSuccessful' => false,
                'itemNumber' => 'TAKEN-1',
                'errors' => ['translated:product_experience_management.customer_item_number.error.item_number_duplicate'],
            ],
            $this->decode($jsonResponse),
        );
    }

    public function testSaveActionSendsAnEmptyItemNumberToZedAndReturnsTheRequiredError(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient(
            $this->once(),
            (new CustomerItemNumberCollectionResponseTransfer())->addError(
                (new ErrorTransfer())->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ITEM_NUMBER_REQUIRED),
            ),
        );

        // Act
        $jsonResponse = $this->createController()->saveAction($this->createRequest(static::CSRF_TOKEN_VALUE, (string)static::ID_PRODUCT_CONCRETE, '  '));

        // Assert
        $this->assertSame(
            [
                'isSuccessful' => false,
                'itemNumber' => '',
                'errors' => ['translated:product_experience_management.customer_item_number.error.item_number_required'],
            ],
            $this->decode($jsonResponse),
        );
    }

    public function testSaveActionRejectsAnInvalidCsrfTokenWithoutZedCall(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->never(), new CustomerItemNumberCollectionResponseTransfer());

        // Act
        $jsonResponse = $this->createController()->saveAction($this->createRequest('wrong-token', (string)static::ID_PRODUCT_CONCRETE, 'PDP-1'));

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $jsonResponse->getStatusCode());
    }

    /**
     * @dataProvider provideInvalidProductConcreteIds
     */
    public function testSaveActionRejectsAnInvalidProductConcreteIdWithoutZedCall(string $idProductConcrete): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->never(), new CustomerItemNumberCollectionResponseTransfer());

        // Act
        $jsonResponse = $this->createController()->saveAction($this->createRequest(static::CSRF_TOKEN_VALUE, $idProductConcrete, 'PDP-1'));

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $jsonResponse->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideInvalidProductConcreteIds(): array
    {
        return [
            'empty' => [''],
            'zero' => ['0'],
            'negative' => ['-1'],
            'not a number' => ['abc'],
        ];
    }

    /**
     * @dataProvider provideInvalidItemNumberParameters
     *
     * @param array<string, mixed> $itemNumberParameter
     */
    public function testSaveActionRejectsANonStringItemNumberWithoutZedCall(array $itemNumberParameter): void
    {
        // Arrange
        $this->mockProductExperienceManagementClient($this->never(), new CustomerItemNumberCollectionResponseTransfer());
        $request = Request::create('/customer-item-number/save', Request::METHOD_POST, [
            '_token' => static::CSRF_TOKEN_VALUE,
            'idProductConcrete' => (string)static::ID_PRODUCT_CONCRETE,
        ] + $itemNumberParameter);

        // Act
        $jsonResponse = $this->createController()->saveAction($request);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $jsonResponse->getStatusCode());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideInvalidItemNumberParameters(): array
    {
        return [
            'array' => [['itemNumber' => ['PDP-1']]],
            'missing' => [[]],
        ];
    }

    public function testDeleteActionDeletesTheCustomerItemNumberOfTheProductForTheCompanyUserOfTheSession(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClientForDelete($this->once(), new CustomerItemNumberCollectionResponseTransfer());

        // Act
        $jsonResponse = $this->createController()->deleteAction($this->createDeleteRequest(static::CSRF_TOKEN_VALUE, (string)static::ID_PRODUCT_CONCRETE));

        // Assert
        $this->assertSame(Response::HTTP_OK, $jsonResponse->getStatusCode());
        $this->assertSame(['isSuccessful' => true, 'errors' => []], $this->decode($jsonResponse));
    }

    public function testDeleteActionReturnsTheTranslatedErrors(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClientForDelete(
            $this->once(),
            (new CustomerItemNumberCollectionResponseTransfer())->addError(
                (new ErrorTransfer())->setMessage(ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_ACCESS_DENIED),
            ),
        );

        // Act
        $jsonResponse = $this->createController()->deleteAction($this->createDeleteRequest(static::CSRF_TOKEN_VALUE, (string)static::ID_PRODUCT_CONCRETE));

        // Assert
        $this->assertSame(
            [
                'isSuccessful' => false,
                'errors' => ['translated:product_experience_management.customer_item_number.error.access_denied'],
            ],
            $this->decode($jsonResponse),
        );
    }

    public function testDeleteActionRejectsAnInvalidCsrfTokenWithoutZedCall(): void
    {
        // Arrange
        $this->mockProductExperienceManagementClientForDelete($this->never(), new CustomerItemNumberCollectionResponseTransfer());

        // Act
        $jsonResponse = $this->createController()->deleteAction($this->createDeleteRequest('wrong-token', (string)static::ID_PRODUCT_CONCRETE));

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $jsonResponse->getStatusCode());
    }

    /**
     * @dataProvider provideInvalidProductConcreteIds
     */
    public function testDeleteActionRejectsAnInvalidProductConcreteIdWithoutZedCall(string $idProductConcrete): void
    {
        // Arrange
        $this->mockProductExperienceManagementClientForDelete($this->never(), new CustomerItemNumberCollectionResponseTransfer());

        // Act
        $jsonResponse = $this->createController()->deleteAction($this->createDeleteRequest(static::CSRF_TOKEN_VALUE, $idProductConcrete));

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $jsonResponse->getStatusCode());
    }

    protected function createController(): CustomerItemNumberController
    {
        return Stub::make(CustomerItemNumberController::class, [
            'getFactory' => new ProductExperienceManagementFactory(),
        ]);
    }

    protected function createRequest(string $token, string $idProductConcrete, string $itemNumber): Request
    {
        return Request::create('/customer-item-number/save', Request::METHOD_POST, [
            '_token' => $token,
            'idProductConcrete' => $idProductConcrete,
            'itemNumber' => $itemNumber,
        ]);
    }

    protected function createDeleteRequest(string $token, string $idProductConcrete): Request
    {
        return Request::create('/customer-item-number/delete', Request::METHOD_POST, [
            '_token' => $token,
            'idProductConcrete' => $idProductConcrete,
        ]);
    }

    protected function mockProductExperienceManagementClientForDelete(
        InvocationOrder $invocationRule,
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
    ): void {
        $productExperienceManagementClientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $productExperienceManagementClientMock->expects($invocationRule)
            ->method('deleteCustomerItemNumberCollection')
            ->with($this->callback(static fn (CustomerItemNumberCollectionDeleteRequestTransfer $customerItemNumberCollectionDeleteRequestTransfer): bool => $customerItemNumberCollectionDeleteRequestTransfer->getProductConcreteIds() === [static::ID_PRODUCT_CONCRETE]
                && $customerItemNumberCollectionDeleteRequestTransfer->getIdCompanyUser() === 11))
            ->willReturn($customerItemNumberCollectionResponseTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $productExperienceManagementClientMock);
    }

    protected function mockProductExperienceManagementClient(
        InvocationOrder $invocationRule,
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
    ): void {
        $productExperienceManagementClientMock = $this->createMock(ProductExperienceManagementClientInterface::class);
        $productExperienceManagementClientMock->expects($invocationRule)
            ->method('saveCustomerItemNumberCollection')
            ->with($this->callback(static fn (CustomerItemNumberCollectionRequestTransfer $customerItemNumberCollectionRequestTransfer): bool => $customerItemNumberCollectionRequestTransfer
                ->getCustomerItemNumbers()
                ->offsetGet(0)
                ->getIdProductConcrete() === static::ID_PRODUCT_CONCRETE))
            ->willReturn($customerItemNumberCollectionResponseTransfer);
        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::CLIENT_PRODUCT_EXPERIENCE_MANAGEMENT, $productExperienceManagementClientMock);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decode(JsonResponse $jsonResponse): array
    {
        return json_decode((string)$jsonResponse->getContent(), true);
    }
}
