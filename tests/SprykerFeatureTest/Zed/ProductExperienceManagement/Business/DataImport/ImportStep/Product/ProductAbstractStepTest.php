<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\DataImport\ImportStep\Product;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Shared\ProductApproval\ProductApprovalConfig;
use Spryker\Zed\ProductApproval\Business\ProductApprovalFacadeInterface;
use SprykerFeature\Zed\ProductExperienceManagement\ProductExperienceManagementDependencyProvider;
use SprykerFeatureTest\Zed\ProductExperienceManagement\ProductExperienceManagementBusinessTester;

/**
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group ImportStep
 * @group Product
 * @group ProductAbstractStepTest
 */
class ProductAbstractStepTest extends Unit
{
    protected const string COLUMN_ABSTRACT_SKU = 'abstract_sku';

    protected const string COLUMN_APPROVAL_STATUS = 'approval_status';

    protected const string COLUMN_TAX_SET_NAME = 'tax_set_name';

    protected const string PROPERTY_NAME_APPROVAL_STATUS_IN_FILE = 'Approval Status';

    protected const string COLUMN_ATTRIBUTES_EN_US = 'attributes.en_us';

    protected const int CSV_ROW_NUMBER = 2;

    protected const string PRODUCT_CONCRETE_STATUS_ACTIVE = 'active';

    protected ProductExperienceManagementBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setDependency(
            ProductExperienceManagementDependencyProvider::FACADE_PRODUCT_APPROVAL,
            $this->createProductApprovalFacadeMock(),
        );
    }

    public function testReturnsErrorWhenApprovalStatusIsAConcreteProductStatus(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildAbstractRow(static::PRODUCT_CONCRETE_STATUS_ACTIVE)];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            sprintf(
                'The \'%s\' value \'%s\' is not valid. Supported values are: %s.',
                static::PROPERTY_NAME_APPROVAL_STATUS_IN_FILE,
                static::PRODUCT_CONCRETE_STATUS_ACTIVE,
                $this->formatAllowedProductStatuses(),
            ),
            $this->findApprovalStatusErrorMessage($response),
        );
    }

    public function testReturnsErrorWhenApprovalStatusIsEmpty(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildAbstractRow('')];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertFalse($response->getIsSuccessful());
        $this->assertSame(
            sprintf(
                'Column \'%s\' has no value for this row. Provide a value and try again. Supported values are: %s',
                static::PROPERTY_NAME_APPROVAL_STATUS_IN_FILE,
                $this->formatAllowedProductStatuses(),
            ),
            $this->findApprovalStatusErrorMessage($response),
        );
    }

    public function testReturnsNoApprovalStatusErrorWhenApprovalStatusIsAnApprovalStatus(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildAbstractRow(ProductApprovalConfig::STATUS_APPROVED)];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertNull($this->findApprovalStatusErrorMessage($response));
    }

    public function testReturnsNoApprovalStatusErrorWhenApprovalStatusIsCapitalized(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => $this->buildAbstractRow(ucfirst(ProductApprovalConfig::STATUS_APPROVED))];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertNull($this->findApprovalStatusErrorMessage($response));
    }

    public function testReturnsErrorWhenAnAttributeHasNoKeyValueFormat(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => [...$this->buildAbstractRow(ProductApprovalConfig::STATUS_APPROVED), static::COLUMN_ATTRIBUTES_EN_US => 'color=Black;touchscreen']];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        $this->assertContains(
            'The \'Attributes (en_US)\' value \'color=Black;touchscreen\' is not valid. Attributes should be separated by semicolon “;” and have key=value format. For example: touchscreen=Yes;color=Black',
            $this->getErrorMessages($response),
        );
    }

    public function testReturnsNoAttributeErrorWhenEveryAttributeHasKeyValueFormat(): void
    {
        // Arrange
        $rows = [static::CSV_ROW_NUMBER => [...$this->buildAbstractRow(ProductApprovalConfig::STATUS_APPROVED), static::COLUMN_ATTRIBUTES_EN_US => 'color=Black; touchscreen=Yes;']];

        // Act
        $response = $this->executeStep($rows);

        // Assert
        foreach ($this->getErrorMessages($response) as $errorMessage) {
            $this->assertStringNotContainsString('Attributes (en_US)', $errorMessage);
        }
    }

    protected function createProductApprovalFacadeMock(): ProductApprovalFacadeInterface
    {
        $productApprovalFacadeMock = $this->createMock(ProductApprovalFacadeInterface::class);
        $productApprovalFacadeMock
            ->method('getApplicableApprovalStatuses')
            ->with(ProductApprovalConfig::STATUS_DRAFT)
            ->willReturn($this->getApplicableApprovalStatuses());

        return $productApprovalFacadeMock;
    }

    /**
     * @return array<string>
     */
    protected function getApplicableApprovalStatuses(): array
    {
        return [
            ProductApprovalConfig::STATUS_DENIED,
            ProductApprovalConfig::STATUS_APPROVED,
            ProductApprovalConfig::STATUS_WAITING_FOR_APPROVAL,
        ];
    }

    protected function formatAllowedProductStatuses(): string
    {
        return implode(', ', array_merge([ProductApprovalConfig::STATUS_DRAFT], $this->getApplicableApprovalStatuses()));
    }

    /**
     * @return array<string, string>
     */
    protected function buildAbstractRow(string $approvalStatus): array
    {
        return [
            static::COLUMN_ABSTRACT_SKU => 'abstract-sku-product-status-test',
            static::COLUMN_APPROVAL_STATUS => $approvalStatus,
            static::COLUMN_TAX_SET_NAME => '',
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    protected function executeStep(array $rows): ImportStepResponseTransfer
    {
        /** @var \SprykerFeature\Zed\ProductExperienceManagement\Business\ProductExperienceManagementBusinessFactory $factory */
        $factory = $this->tester->getFactory();

        return $this->tester->executeImportStepAfterValidation(
            $factory->createProductAbstractStep(),
            $this->tester->createImportStepRequest(
                $rows,
                [static::COLUMN_APPROVAL_STATUS => static::PROPERTY_NAME_APPROVAL_STATUS_IN_FILE, static::COLUMN_ATTRIBUTES_EN_US => 'Attributes (en_US)'],
            ),
            [$factory->createProductCoreValidator()],
        );
    }

    protected function findApprovalStatusErrorMessage(ImportStepResponseTransfer $response): ?string
    {
        foreach ($response->getErrors() as $error) {
            if (str_contains((string)$error->getErrorMessage(), static::PROPERTY_NAME_APPROVAL_STATUS_IN_FILE)) {
                return $error->getErrorMessage();
            }
        }

        return null;
    }

    /**
     * @return array<string>
     */
    protected function getErrorMessages(ImportStepResponseTransfer $response): array
    {
        $errorMessages = [];

        foreach ($response->getErrors() as $error) {
            $errorMessages[] = $error->getErrorMessageOrFail();
        }

        return $errorMessages;
    }
}
