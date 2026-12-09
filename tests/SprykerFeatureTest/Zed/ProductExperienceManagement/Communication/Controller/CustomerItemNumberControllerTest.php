<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Controller;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\UserTransfer;
use ReflectionProperty;
use Spryker\Service\Container\Container;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\Kernel\Business\AbstractFacade;
use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use Spryker\Zed\Kernel\Communication\Controller\AbstractController;
use Spryker\Zed\User\Business\UserFacadeInterface;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Form\CustomerItemNumberForm;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\ProductExperienceManagementCommunicationFactory;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReplacementHintReaderInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Controller
 * @group CustomerItemNumberControllerTest
 * Add your own group annotations below this line
 */
class CustomerItemNumberControllerTest extends Unit
{
    /**
     * @uses \Spryker\Zed\Messenger\Communication\Plugin\Application\MessengerApplicationPlugin::SERVICE_MESSENGER
     */
    protected const string SERVICE_MESSENGER = 'messenger';

    /**
     * @uses \Spryker\Zed\Kernel\Communication\Plugin\EventDispatcher\RedirectUrlValidationEventDispatcherPlugin::FLAG_EVENT_BASED_REDIRECT_URL_VALIDATION_ENABLED
     */
    protected const string FLAG_EVENT_BASED_REDIRECT_URL_VALIDATION_ENABLED = 'FLAG_EVENT_BASED_REDIRECT_URL_VALIDATION_ENABLED';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::REDIRECT_URL_INDEX
     */
    protected const string REDIRECT_URL_INDEX = '/product-experience-management/customer-item-number';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::REDIRECT_URL_CREATE
     */
    protected const string REDIRECT_URL_CREATE = '/product-experience-management/customer-item-number/create';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::PARAM_ID_CUSTOMER_ITEM_NUMBER
     */
    protected const string PARAM_ID_CUSTOMER_ITEM_NUMBER = 'id-customer-item-number';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_CREATE_SUCCESS
     */
    protected const string MESSAGE_CREATE_SUCCESS = 'The item number was created.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_UPDATE_SUCCESS
     */
    protected const string MESSAGE_UPDATE_SUCCESS = 'The item number was updated.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_REPLACED_SUCCESS
     */
    protected const string MESSAGE_REPLACED_SUCCESS = 'The product already had the item number %previousItemNumber%. The record was updated.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::PARAMETER_PREVIOUS_ITEM_NUMBER
     */
    protected const string PARAMETER_PREVIOUS_ITEM_NUMBER = '%previousItemNumber%';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_NOT_FOUND
     */
    protected const string MESSAGE_NOT_FOUND = 'Item number not found.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReplacementHintReader::MESSAGE_PRODUCT_ALREADY_USES_AND_SAVING_CHANGES_IT
     */
    protected const string FORMAT_REPLACEMENT_HINT = '%s already uses %s for this product. Saving changes it to %s.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReplacementHintReader::MESSAGE_PRODUCT_ALREADY_USES
     */
    protected const string FORMAT_REPLACEMENT_HINT_WITHOUT_ITEM_NUMBER = '%s already uses %s for this product.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Reader\CustomerItemNumberReplacementHintReader::SEPARATOR_OWNER
     */
    protected const string FORMAT_OWNER_NAME = '%s / %s';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Formatter\CustomerNameFormatter::format()
     */
    protected const string FORMAT_CUSTOMER_NAME = '%s %s (%s)';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_ACTIVATE_SUCCESS
     */
    protected const string MESSAGE_ACTIVATE_SUCCESS = 'The item number is now active.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_DEACTIVATE_SUCCESS
     */
    protected const string MESSAGE_DEACTIVATE_SUCCESS = 'The item number is now inactive.';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::MESSAGE_CSRF_TOKEN_INVALID
     */
    protected const string MESSAGE_CSRF_TOKEN_INVALID = 'The form is no longer valid. Open the page again and retry.';

    /**
     * @uses \SprykerFeature\Service\ProductExperienceManagement\Owner\CustomerItemNumberOwnerBuilder::OWNER_KEY_PATTERN_COMPANY
     */
    protected const string OWNER_KEY_PATTERN_COMPANY = 'c%d';

    protected const string KEY_FORM = 'customerItemNumberForm';

    protected const string KEY_REPLACEMENT_HINT_SEGMENTS = 'customerItemNumberReplacementHintSegments';

    /**
     * @uses \SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\CustomerItemNumberController::KEY_REPLACEMENT_HINT_SEGMENTS
     */
    protected const string KEY_RESPONSE_REPLACEMENT_HINT_SEGMENTS = 'replacementHintSegments';

    protected const string KEY_READ_ONLY_ROWS = 'customerItemNumberReadOnlyRows';

    protected const string SERVER_REQUEST_METHOD = 'REQUEST_METHOD';

    protected const string VALUE_ACTIVE = '1';

    protected const string ITEM_NUMBER_PREFIX = 'CIN-CONTROLLER-';

    protected const string USER_FIRST_NAME = 'Admin';

    protected const string USER_LAST_NAME = 'Spryker';

    protected const int ID_CUSTOMER_ITEM_NUMBER_UNKNOWN = 999999999;

    protected ProductExperienceManagementCommunicationTester $tester;

    protected InMemoryMessenger $inMemoryMessenger;

    protected function _before(): void
    {
        $userFacadeMock = $this->createMock(UserFacadeInterface::class);
        $userFacadeMock->method('getCurrentUser')->willReturn(
            (new UserTransfer())->setFirstName(static::USER_FIRST_NAME)->setLastName(static::USER_LAST_NAME),
        );

        $this->tester->setDependency(ProductExperienceManagementDependencyProvider::FACADE_USER, $userFacadeMock);
    }

    public function testCreateActionRendersTheFormWhenNothingWasSubmitted(): void
    {
        // Act
        $viewData = $this->createController()->createAction(new Request());

        // Assert
        $this->assertInstanceOf(FormView::class, $viewData[static::KEY_FORM]);
    }

    public function testEditActionReportsTheItemNumberAsNotFoundAndReturnsToTheListWhenItDoesNotExist(): void
    {
        // Act
        $response = $this->createController()->editAction(
            new Request([static::PARAM_ID_CUSTOMER_ITEM_NUMBER => static::ID_CUSTOMER_ITEM_NUMBER_UNKNOWN]),
        );

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_NOT_FOUND, $this->getReportedErrorMessage());
    }

    /**
     * @dataProvider provideIdsThatNameNoItemNumber
     */
    public function testEditActionReturnsToTheListWhenTheIdIsMissingOrMalformed(?string $idCustomerItemNumber): void
    {
        // Arrange
        $query = $idCustomerItemNumber === null
            ? []
            : [static::PARAM_ID_CUSTOMER_ITEM_NUMBER => $idCustomerItemNumber];

        // Act
        $response = $this->createController()->editAction(new Request($query));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_NOT_FOUND, $this->getReportedErrorMessage());
    }

    /**
     * @return array<string, array<int, string|null>>
     */
    public function provideIdsThatNameNoItemNumber(): array
    {
        return [
            'no id at all' => [null],
            'empty id' => [''],
            'non-numeric id' => ['not-a-number'],
            'zero' => ['0'],
            'decimal that a cast would turn into an id' => ['1.5'],
            'exponent that a cast would turn into an id' => ['1e3'],
            'negative id' => ['-1'],
        ];
    }

    public function testEditActionRendersTheFormAndTheReadOnlyOwnerAndProductWhenTheItemNumberExists(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber();

        // Act
        $viewData = $this->createController()->editAction(
            new Request([
                static::PARAM_ID_CUSTOMER_ITEM_NUMBER => (string)$customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            ]),
        );

        // Assert
        $this->assertInstanceOf(FormView::class, $viewData[static::KEY_FORM]);
        $this->assertNotSame([], $viewData[static::KEY_READ_ONLY_ROWS]);
    }

    public function testCreateActionSavesTheItemNumberAndReturnsToTheListOnSave(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $itemNumber = $this->createItemNumber();

        // Act
        $response = $this->createController()->createAction(
            $this->createCreateRequest($companyTransfer, $productConcreteTransfer, $itemNumber),
        );

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_CREATE_SUCCESS, $this->getReportedSuccessMessage());
        $this->assertSame($itemNumber, $this->findStoredItemNumber(
            $companyTransfer,
            $productConcreteTransfer->getIdProductConcreteOrFail(),
        ));
    }

    public function testCreateActionReturnsToTheCreatePageOnSaveAndAddAnother(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();

        // Act
        $response = $this->createController()->createAction($this->createCreateRequest(
            $companyTransfer,
            $this->tester->haveProduct(),
            $this->createItemNumber(),
            true,
        ));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(static::REDIRECT_URL_CREATE, $response->getTargetUrl());
    }

    public function testCreateActionReportsTheReplacedNumberWhenTheOwnerAlreadyHadOneForTheProduct(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $previousCustomerItemNumberTransfer = $this->haveCustomerItemNumber(
            $companyTransfer,
            $productConcreteTransfer,
        );
        $itemNumber = $this->createItemNumber();

        // Act
        $this->createController()->createAction(
            $this->createCreateRequest($companyTransfer, $productConcreteTransfer, $itemNumber),
        );

        // Assert
        $this->assertSame(static::MESSAGE_REPLACED_SUCCESS, $this->getReportedSuccessMessage());
        $this->assertSame(
            [static::PARAMETER_PREVIOUS_ITEM_NUMBER => $previousCustomerItemNumberTransfer->getItemNumberOrFail()],
            $this->getReportedSuccessMessageParameters(),
        );
        $this->assertSame($itemNumber, $this->findStoredItemNumber(
            $companyTransfer,
            $productConcreteTransfer->getIdProductConcreteOrFail(),
        ));
    }

    public function testReplacementHintActionAnswersTheSentenceWhenTheOwnerAlreadyHasANumberForTheProduct(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $replacedCustomerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer, $productConcreteTransfer);
        $itemNumber = $this->createItemNumber();

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $itemNumber,
        ));

        // Assert
        $this->assertSame(
            sprintf(
                static::FORMAT_REPLACEMENT_HINT,
                $companyTransfer->getNameOrFail(),
                $replacedCustomerItemNumberTransfer->getItemNumberOrFail(),
                $itemNumber,
            ),
            $this->getAnsweredReplacementHint($response),
        );
    }

    public function testReplacementHintActionEmphasisesTheStoredNumberAndTheEnteredNumberOnly(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $replacedCustomerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer, $productConcreteTransfer);
        $itemNumber = $this->createItemNumber();

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $itemNumber,
        ));

        // Assert
        $this->assertSame(
            [$replacedCustomerItemNumberTransfer->getItemNumberOrFail(), $itemNumber],
            $this->getEmphasisedHintTexts($this->getAnsweredReplacementHintSegments($response)),
        );
    }

    public function testReplacementHintActionEmphasisesTheStoredNumberWhenNoItemNumberWasEntered(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $replacedCustomerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer, $productConcreteTransfer);

        // Act
        $response = $this->createController()->replacementHintAction(
            $this->createHintRequest($companyTransfer, $productConcreteTransfer, ''),
        );

        // Assert
        $this->assertSame(
            [$replacedCustomerItemNumberTransfer->getItemNumberOrFail()],
            $this->getEmphasisedHintTexts($this->getAnsweredReplacementHintSegments($response)),
        );
    }

    public function testReplacementHintActionAnswersNothingWhenTheOwnerHasNoNumberForTheProduct(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $this->tester->haveProduct(),
            $this->createItemNumber(),
        ));

        // Assert
        $this->assertNull($this->getAnsweredReplacementHint($response));
    }

    public function testReplacementHintActionNamesTheStoredNumberWhenOnlyTheOwnerAndTheProductAreChosen(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer, $productConcreteTransfer);

        // Act
        $response = $this->createController()->replacementHintAction(
            $this->createHintRequest($companyTransfer, $productConcreteTransfer, ''),
        );

        // Assert
        $this->assertSame(
            sprintf(
                static::FORMAT_REPLACEMENT_HINT_WITHOUT_ITEM_NUMBER,
                $companyTransfer->getNameOrFail(),
                $customerItemNumberTransfer->getItemNumberOrFail(),
            ),
            $this->getAnsweredReplacementHint($response),
        );
    }

    public function testReplacementHintActionDropsTheChangeClauseWhenTheSubmittedNumberIsTheStoredOne(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer, $productConcreteTransfer);

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $customerItemNumberTransfer->getItemNumberOrFail(),
        ));

        // Assert
        $this->assertSame(
            sprintf(
                static::FORMAT_REPLACEMENT_HINT_WITHOUT_ITEM_NUMBER,
                $companyTransfer->getNameOrFail(),
                $customerItemNumberTransfer->getItemNumberOrFail(),
            ),
            $this->getAnsweredReplacementHint($response),
        );
    }

    public function testReplacementHintActionAnswersNothingAtTheBusinessUnitLevelWhenNoBusinessUnitWasChosen(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->haveBusinessUnitCustomerItemNumber(
            $companyTransfer,
            $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer),
            $productConcreteTransfer,
        );

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $this->createItemNumber(),
        ));

        // Assert
        $this->assertNull($this->getAnsweredReplacementHint($response));
    }

    public function testReplacementHintActionNamesTheCompanyAndTheCustomerAtTheCustomerLevel(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        );
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $customerTransfer = $this->tester->haveCustomer();
        $productConcreteTransfer = $this->tester->haveProduct();
        $replacedCustomerItemNumberTransfer = $this->tester->haveCustomerItemNumberWithResolvedOwner([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $this->createItemNumber(),
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);
        $itemNumber = $this->createItemNumber();

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $itemNumber,
            customerTransfer: $customerTransfer,
        ));

        // Assert
        $this->assertSame(
            sprintf(
                static::FORMAT_REPLACEMENT_HINT,
                sprintf(
                    static::FORMAT_OWNER_NAME,
                    $companyTransfer->getNameOrFail(),
                    sprintf(
                        static::FORMAT_CUSTOMER_NAME,
                        $customerTransfer->getFirstNameOrFail(),
                        $customerTransfer->getLastNameOrFail(),
                        $customerTransfer->getEmailOrFail(),
                    ),
                ),
                $replacedCustomerItemNumberTransfer->getItemNumberOrFail(),
                $itemNumber,
            ),
            $this->getAnsweredReplacementHint($response),
        );
    }

    public function testReplacementHintActionAnswersNothingAtTheCustomerLevelWhenNoCustomerWasChosen(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_CUSTOMER,
        );
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $this->tester->haveCustomerItemNumberWithResolvedOwner([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_CUSTOMER => $this->tester->haveCustomer()->getIdCustomerOrFail(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $this->createItemNumber(),
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $this->createItemNumber(),
        ));

        // Assert
        $this->assertNull($this->getAnsweredReplacementHint($response));
    }

    public function testReplacementHintActionNamesTheCompanyAndTheBusinessUnitAtTheBusinessUnitLevel(): void
    {
        // Arrange
        $this->tester->mockCustomerItemNumberOwnerLevel(
            SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_OWNER_LEVEL_COMPANY_BUSINESS_UNIT,
        );
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnitWithKey($companyTransfer);
        $productConcreteTransfer = $this->tester->haveProduct();
        $replacedCustomerItemNumberTransfer = $this->haveBusinessUnitCustomerItemNumber(
            $companyTransfer,
            $companyBusinessUnitTransfer,
            $productConcreteTransfer,
        );
        $itemNumber = $this->createItemNumber();

        // Act
        $response = $this->createController()->replacementHintAction($this->createHintRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $itemNumber,
            $companyBusinessUnitTransfer,
        ));

        // Assert
        $this->assertSame(
            sprintf(
                static::FORMAT_REPLACEMENT_HINT,
                sprintf(
                    static::FORMAT_OWNER_NAME,
                    $companyTransfer->getNameOrFail(),
                    $companyBusinessUnitTransfer->getNameOrFail(),
                ),
                $replacedCustomerItemNumberTransfer->getItemNumberOrFail(),
                $itemNumber,
            ),
            $this->getAnsweredReplacementHint($response),
        );
    }

    public function testCreateActionRendersTheReplacementHintWhenTheFormComesBack(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $productConcreteTransfer = $this->tester->haveProduct();
        $replacedCustomerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer, $productConcreteTransfer);
        $takenCustomerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer);

        // Act
        $viewData = $this->createController()->createAction($this->createCreateRequest(
            $companyTransfer,
            $productConcreteTransfer,
            $takenCustomerItemNumberTransfer->getItemNumberOrFail(),
        ));

        // Assert
        $this->assertSame(
            sprintf(
                static::FORMAT_REPLACEMENT_HINT,
                $companyTransfer->getNameOrFail(),
                $replacedCustomerItemNumberTransfer->getItemNumberOrFail(),
                $takenCustomerItemNumberTransfer->getItemNumberOrFail(),
            ),
            $this->joinHintSegments($viewData[static::KEY_REPLACEMENT_HINT_SEGMENTS]),
        );
    }

    public function testCreateActionRendersNoReplacementHintWhenNothingWasSubmitted(): void
    {
        // Act
        $viewData = $this->createController()->createAction(new Request());

        // Assert
        $this->assertSame([], $viewData[static::KEY_REPLACEMENT_HINT_SEGMENTS]);
    }

    public function testCreateActionShowsAnErrorOnTheFormWhenTheOwnerAlreadyUsesTheItemNumberForAnotherProduct(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $customerItemNumberTransfer = $this->haveCustomerItemNumber($companyTransfer);

        // Act
        $viewData = $this->createController()->createAction($this->createCreateRequest(
            $companyTransfer,
            $this->tester->haveProduct(),
            $customerItemNumberTransfer->getItemNumberOrFail(),
        ));

        // Assert
        $this->assertCount(1, $viewData[static::KEY_FORM]->vars['errors']);
    }

    public function testEditActionChangesTheItemNumberAndReturnsToTheList(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber();
        $itemNumber = $this->createItemNumber();

        // Act
        $response = $this->createController()->editAction($this->createEditRequest(
            $customerItemNumberTransfer,
            $itemNumber,
        ));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_UPDATE_SUCCESS, $this->getReportedSuccessMessage());
        $this->assertSame(
            $itemNumber,
            $this->tester
                ->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->getItemNumber(),
        );
    }

    public function testDeactivateActionSetsTheItemNumberInactiveAndReturnsToTheList(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber();

        // Act
        $response = $this->createController()->deactivateAction(
            $this->createStatusRequest($customerItemNumberTransfer),
        );

        // Assert
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_DEACTIVATE_SUCCESS, $this->getReportedSuccessMessage());
        $this->assertFalse(
            $this->tester
                ->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->getIsActive(),
        );
    }

    public function testDeactivateActionChangesNothingWhenTheStatusFormWasNotSubmitted(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber();
        $request = new Request(
            [static::PARAM_ID_CUSTOMER_ITEM_NUMBER => (string)$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()],
        );

        // Act
        $response = $this->createController()->deactivateAction($request);

        // Assert
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_CSRF_TOKEN_INVALID, $this->getReportedErrorMessage());
        $this->assertTrue(
            $this->tester
                ->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->getIsActive(),
        );
    }

    public function testActivateActionChangesNothingWhenTheStatusFormWasNotSubmitted(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber(isActive: false);
        $request = new Request(
            [static::PARAM_ID_CUSTOMER_ITEM_NUMBER => (string)$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()],
        );

        // Act
        $response = $this->createController()->activateAction($request);

        // Assert
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_CSRF_TOKEN_INVALID, $this->getReportedErrorMessage());
        $this->assertFalse(
            $this->tester
                ->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->getIsActive(),
        );
    }

    public function testActivateActionSetsAnInactiveItemNumberActiveAgainAndReturnsToTheList(): void
    {
        // Arrange
        $customerItemNumberTransfer = $this->haveCustomerItemNumber(isActive: false);

        // Act
        $response = $this->createController()->activateAction(
            $this->createStatusRequest($customerItemNumberTransfer),
        );

        // Assert
        $this->assertSame(static::REDIRECT_URL_INDEX, $response->getTargetUrl());
        $this->assertSame(static::MESSAGE_ACTIVATE_SUCCESS, $this->getReportedSuccessMessage());
        $this->assertTrue(
            $this->tester
                ->getCustomerItemNumberEntity($customerItemNumberTransfer->getIdCustomerItemNumberOrFail())
                ->getIsActive(),
        );
    }

    protected function createController(): CustomerItemNumberController
    {
        $this->inMemoryMessenger = new InMemoryMessenger();

        $container = new Container();
        $container->set(static::SERVICE_MESSENGER, $this->inMemoryMessenger);
        $container->set(static::FLAG_EVENT_BASED_REDIRECT_URL_VALIDATION_ENABLED, true);

        $facade = $this->tester->getFacade();
        $factory = $this->tester->getFactory();
        $this->setProtectedProperty($factory, AbstractCommunicationFactory::class, 'facade', $facade);
        $this->getFacadeBusinessFactory($facade)->setConfig($this->tester->getModuleConfig());

        $customerItemNumberController = new CustomerItemNumberController();
        $customerItemNumberController->setApplication($container);
        $this->setProtectedProperty($customerItemNumberController, AbstractController::class, 'factory', $factory);
        $this->setProtectedProperty($customerItemNumberController, AbstractController::class, 'facade', $facade);

        return $customerItemNumberController;
    }

    protected function getFacadeBusinessFactory(AbstractFacade $facade): AbstractBusinessFactory
    {
        return (new ReflectionProperty(AbstractFacade::class, 'factory'))->getValue($facade);
    }

    protected function setProtectedProperty(object $object, string $declaringClass, string $propertyName, mixed $value): void
    {
        (new ReflectionProperty($declaringClass, $propertyName))->setValue($object, $value);
    }

    protected function getReportedSuccessMessage(): ?string
    {
        $messageTransfers = $this->inMemoryMessenger->getSuccessMessageTransfers();
        $messageTransfer = reset($messageTransfers);

        return $messageTransfer === false ? null : $messageTransfer->getValue();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getReportedSuccessMessageParameters(): array
    {
        $messageTransfers = $this->inMemoryMessenger->getSuccessMessageTransfers();
        $messageTransfer = reset($messageTransfers);

        return $messageTransfer === false ? [] : $messageTransfer->getParameters();
    }

    protected function getReportedErrorMessage(): ?string
    {
        $messageTransfers = $this->inMemoryMessenger->getErrorMessageTransfers();
        $messageTransfer = reset($messageTransfers);

        return $messageTransfer === false ? null : $messageTransfer->getValue();
    }

    protected function createCreateRequest(
        CompanyTransfer $companyTransfer,
        ProductConcreteTransfer $productConcreteTransfer,
        string $itemNumber,
        bool $isSaveAndAddAnotherClicked = false,
    ): Request {
        $submittedCustomerItemNumber = [
            CustomerItemNumberTransfer::ID_COMPANY => (string)$companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
            CustomerItemNumberTransfer::IS_ACTIVE => static::VALUE_ACTIVE,
        ];

        if ($isSaveAndAddAnotherClicked) {
            $submittedCustomerItemNumber[CustomerItemNumberForm::BUTTON_SAVE_AND_ADD_ANOTHER] = '';
        }

        return $this->createPostRequest($submittedCustomerItemNumber);
    }

    protected function createHintRequest(
        CompanyTransfer $companyTransfer,
        ProductConcreteTransfer $productConcreteTransfer,
        string $itemNumber,
        ?CompanyBusinessUnitTransfer $companyBusinessUnitTransfer = null,
        ?CustomerTransfer $customerTransfer = null,
    ): Request {
        $submittedCustomerItemNumber = [
            CustomerItemNumberTransfer::ID_COMPANY => (string)$companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
            CustomerItemNumberTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
        ];

        if ($companyBusinessUnitTransfer !== null) {
            $submittedCustomerItemNumber[CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT]
                = (string)$companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail();
        }

        if ($customerTransfer !== null) {
            $submittedCustomerItemNumber[CustomerItemNumberTransfer::ID_CUSTOMER]
                = (string)$customerTransfer->getIdCustomerOrFail();
        }

        return new Request([CustomerItemNumberForm::BLOCK_PREFIX => $submittedCustomerItemNumber]);
    }

    protected function haveBusinessUnitCustomerItemNumber(
        CompanyTransfer $companyTransfer,
        CompanyBusinessUnitTransfer $companyBusinessUnitTransfer,
        ProductConcreteTransfer $productConcreteTransfer,
    ): CustomerItemNumberTransfer {
        return $this->tester->haveCustomerItemNumberWithResolvedOwner([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::ID_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnitOrFail(),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $this->createItemNumber(),
            CustomerItemNumberTransfer::IS_ACTIVE => true,
        ]);
    }

    protected function getAnsweredReplacementHint(JsonResponse $response): ?string
    {
        return $this->joinHintSegments($this->getAnsweredReplacementHintSegments($response));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getAnsweredReplacementHintSegments(JsonResponse $response): array
    {
        $answer = json_decode((string)$response->getContent(), true);

        return $answer[static::KEY_RESPONSE_REPLACEMENT_HINT_SEGMENTS] ?? [];
    }

    /**
     * @param array<int, array<string, mixed>> $hintSegments
     */
    protected function joinHintSegments(array $hintSegments): ?string
    {
        if ($hintSegments === []) {
            return null;
        }

        return implode('', array_column($hintSegments, CustomerItemNumberReplacementHintReaderInterface::KEY_TEXT));
    }

    /**
     * @param array<int, array<string, mixed>> $hintSegments
     *
     * @return array<int, string>
     */
    protected function getEmphasisedHintTexts(array $hintSegments): array
    {
        $emphasisedHintSegments = array_filter(
            $hintSegments,
            static fn (array $hintSegment): bool => $hintSegment[CustomerItemNumberReplacementHintReaderInterface::KEY_IS_EMPHASISED] === true,
        );

        return array_values(array_column($emphasisedHintSegments, CustomerItemNumberReplacementHintReaderInterface::KEY_TEXT));
    }

    protected function createEditRequest(
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        string $itemNumber,
    ): Request {
        return $this->createPostRequest(
            [
                CustomerItemNumberTransfer::ITEM_NUMBER => $itemNumber,
                CustomerItemNumberTransfer::IS_ACTIVE => static::VALUE_ACTIVE,
            ],
            [
                static::PARAM_ID_CUSTOMER_ITEM_NUMBER => (string)$customerItemNumberTransfer->getIdCustomerItemNumberOrFail(),
            ],
        );
    }

    /**
     * Activate and deactivate POST a CSRF-token-only form, which the request has to name.
     */
    protected function createStatusRequest(CustomerItemNumberTransfer $customerItemNumberTransfer): Request
    {
        $statusFormName = (new ProductExperienceManagementCommunicationFactory())
            ->createCustomerItemNumberStatusForm()
            ->getName();

        return new Request(
            [static::PARAM_ID_CUSTOMER_ITEM_NUMBER => (string)$customerItemNumberTransfer->getIdCustomerItemNumberOrFail()],
            [$statusFormName => []],
            [],
            [],
            [],
            [static::SERVER_REQUEST_METHOD => Request::METHOD_POST],
        );
    }

    /**
     * @param array<string, mixed> $submittedCustomerItemNumber
     * @param array<string, mixed> $query
     */
    protected function createPostRequest(array $submittedCustomerItemNumber, array $query = []): Request
    {
        return new Request(
            $query,
            [CustomerItemNumberForm::BLOCK_PREFIX => $submittedCustomerItemNumber],
            [],
            [],
            [],
            [static::SERVER_REQUEST_METHOD => Request::METHOD_POST],
        );
    }

    protected function haveCustomerItemNumber(
        ?CompanyTransfer $companyTransfer = null,
        ?ProductConcreteTransfer $productConcreteTransfer = null,
        bool $isActive = true,
    ): CustomerItemNumberTransfer {
        $companyTransfer ??= $this->tester->haveCompanyWithKey();
        $productConcreteTransfer ??= $this->tester->haveProduct();

        return $this->tester->haveCustomerItemNumber([
            CustomerItemNumberTransfer::ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            CustomerItemNumberTransfer::OWNER_KEY => $this->createOwnerKey($companyTransfer),
            CustomerItemNumberTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            CustomerItemNumberTransfer::ITEM_NUMBER => $this->createItemNumber(),
            CustomerItemNumberTransfer::IS_ACTIVE => $isActive,
        ]);
    }

    protected function findStoredItemNumber(CompanyTransfer $companyTransfer, int $idProductConcrete): ?string
    {
        foreach ($this->tester->getCustomerItemNumberIdsByOwnerKey($this->createOwnerKey($companyTransfer)) as $idCustomerItemNumber) {
            $customerItemNumberEntity = $this->tester->getCustomerItemNumberEntity($idCustomerItemNumber);

            if ($customerItemNumberEntity->getFkProduct() === $idProductConcrete) {
                return $customerItemNumberEntity->getItemNumber();
            }
        }

        return null;
    }

    protected function createOwnerKey(CompanyTransfer $companyTransfer): string
    {
        return sprintf(static::OWNER_KEY_PATTERN_COMPANY, $companyTransfer->getIdCompanyOrFail());
    }

    protected function createItemNumber(): string
    {
        return uniqid(static::ITEM_NUMBER_PREFIX, true);
    }
}
