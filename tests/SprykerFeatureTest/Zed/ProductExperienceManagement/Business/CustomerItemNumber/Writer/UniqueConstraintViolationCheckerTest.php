<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeatureTest\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use Codeception\Test\Unit;
use PDOException;
use Propel\Runtime\Exception\PropelException;
use RuntimeException;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer\UniqueConstraintViolationChecker;
use Throwable;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Zed
 * @group ProductExperienceManagement
 * @group Business
 * @group CustomerItemNumber
 * @group Writer
 * @group UniqueConstraintViolationCheckerTest
 * Add your own group annotations below this line
 */
class UniqueConstraintViolationCheckerTest extends Unit
{
    protected const string INDEX_PRODUCT = 'spy_customer_item_number-unique-owner_key-fk_product';

    /**
     * @dataProvider getThrowablesDataProvider
     */
    public function testFindUniqueConstraintViolationErrorMessageReturnsTheErrorOfTheViolatedIndex(
        Throwable $throwable,
        ?string $expectedErrorMessage,
    ): void {
        // Act
        $errorMessage = (new UniqueConstraintViolationChecker())->findUniqueConstraintViolationErrorMessage($throwable);

        // Assert
        $this->assertSame($expectedErrorMessage, $errorMessage);
    }

    /**
     * @return array<string, array<\Throwable|string|null>>
     */
    protected function getThrowablesDataProvider(): array
    {
        $productAlreadyMappedMessage = ProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_ALREADY_MAPPED;

        return [
            'MariaDB product index with table prefix' => [
                new PropelException('insert failed', 0, $this->createPdoException(['23000', 1062, sprintf("Duplicate entry 'c1-7' for key 'spy_customer_item_number.%s'", static::INDEX_PRODUCT)])),
                $productAlreadyMappedMessage,
            ],
            'MariaDB unknown unique index' => [
                new PropelException('insert failed', 0, $this->createPdoException(['23000', 1062, "Duplicate entry '1' for key 'PRIMARY'"])),
                null,
            ],
            'PostgreSQL primary key' => [
                $this->createPdoException(['23505', 7, 'ERROR: duplicate key value violates unique constraint "spy_customer_item_number_pkey"']),
                null,
            ],
            'PostgreSQL product index' => [
                new PropelException('insert failed', 0, $this->createPdoException(['23505', 7, sprintf('ERROR: duplicate key value violates unique constraint "%s"', static::INDEX_PRODUCT)])),
                $productAlreadyMappedMessage,
            ],
            'MariaDB foreign key violation' => [new PropelException('insert failed', 0, $this->createPdoException(['23000', 1452, 'Cannot add or update a child row'])), null],
            'PostgreSQL foreign key violation' => [$this->createPdoException(['23503', 7, 'violates foreign key constraint']), null],
            'connection error' => [new PropelException('insert failed', 0, $this->createPdoException(['HY000', 2006, 'MySQL server has gone away'])), null],
            'PDO exception without error info' => [new PDOException('no info'), null],
            'no PDO exception' => [new PropelException('insert failed', 0, new RuntimeException('other')), null],
        ];
    }

    /**
     * @param array<int, int|string> $errorInfo
     */
    protected function createPdoException(array $errorInfo): PDOException
    {
        $pdoException = new PDOException((string)$errorInfo[2]);
        $pdoException->errorInfo = $errorInfo;

        return $pdoException;
    }
}
