<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Communication\Controller;

use Codeception\Test\Unit;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Controller\SuggestController;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementCommunicationTester;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Communication
 * @group Controller
 * @group SuggestControllerTest
 * Add your own group annotations below this line
 */
class SuggestControllerTest extends Unit
{
    protected const string KEY_RESULTS = 'results';

    protected const string PARAM_TERM = 'term';

    protected ProductExperienceManagementCommunicationTester $tester;

    public function testTheCustomerSuggestionAnswersTheCustomersOfTheGivenCompany(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $customerTransfer = $this->tester->haveCustomerWithCompanyUser($companyTransfer);

        // Act
        $response = (new SuggestController())->companyCustomerAction($this->createRequest([
            SuggestController::PARAM_ID_COMPANY => $companyTransfer->getIdCompanyOrFail(),
            static::PARAM_TERM => $customerTransfer->getEmailOrFail(),
        ]));

        // Assert
        $suggestions = json_decode((string)$response->getContent(), true)[static::KEY_RESULTS];
        $this->assertNotSame([], $suggestions, 'The customer suggestion answered no customer of the company.');
        $this->assertSame(
            [$customerTransfer->getIdCustomerOrFail()],
            array_column($suggestions, 'id'),
        );
    }

    public function testTheCustomerSuggestionLeavesOutCustomersOfAnotherCompany(): void
    {
        // Arrange
        $companyTransfer = $this->tester->haveCompanyWithKey();
        $customerTransfer = $this->tester->haveCustomerWithCompanyUser($companyTransfer);
        $otherCompanyTransfer = $this->tester->haveCompanyWithKey();

        // Act
        $response = (new SuggestController())->companyCustomerAction($this->createRequest([
            SuggestController::PARAM_ID_COMPANY => $otherCompanyTransfer->getIdCompanyOrFail(),
            static::PARAM_TERM => $customerTransfer->getEmailOrFail(),
        ]));

        // Assert
        $this->assertSame([], json_decode((string)$response->getContent(), true)[static::KEY_RESULTS]);
    }

    public function testTheCustomerSuggestionAnswersNothingWithoutACompany(): void
    {
        // Act
        $response = (new SuggestController())->companyCustomerAction($this->createRequest([]));

        // Assert
        $this->assertSame([], json_decode((string)$response->getContent(), true)[static::KEY_RESULTS]);
    }

    /**
     * @param array<string, mixed> $query
     */
    protected function createRequest(array $query): Request
    {
        return new Request($query);
    }
}
