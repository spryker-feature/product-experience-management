<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use PDOException;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use Throwable;

class UniqueConstraintViolationChecker implements UniqueConstraintViolationCheckerInterface
{
    /**
     * @see spy_customer_item_number.schema.xml
     */
    protected const string UNIQUE_INDEX_OWNER_KEY_FK_PRODUCT = 'spy_customer_item_number-unique-owner_key-fk_product';

    protected const string SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION = '23000';

    protected const int MYSQL_ERROR_CODE_DUPLICATE_ENTRY = 1062;

    protected const string SQLSTATE_POSTGRESQL_UNIQUE_VIOLATION = '23505';

    /**
     * @var array<string, string>
     */
    protected const array ERROR_MESSAGES_INDEXED_BY_UNIQUE_INDEX = [
        self::UNIQUE_INDEX_OWNER_KEY_FK_PRODUCT => SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_PRODUCT_ALREADY_MAPPED,
    ];

    public function findUniqueConstraintViolationErrorMessage(Throwable $throwable): ?string
    {
        for ($currentThrowable = $throwable; $currentThrowable !== null; $currentThrowable = $currentThrowable->getPrevious()) {
            if ($currentThrowable instanceof PDOException) {
                return $this->findErrorMessageByErrorInfo($currentThrowable->errorInfo ?? []);
            }
        }

        return null;
    }

    /**
     * @param array<int, mixed> $errorInfo
     */
    protected function findErrorMessageByErrorInfo(array $errorInfo): ?string
    {
        if (!$this->isUniqueConstraintViolation($errorInfo)) {
            return null;
        }

        $driverMessage = (string)($errorInfo[2] ?? '');

        foreach (static::ERROR_MESSAGES_INDEXED_BY_UNIQUE_INDEX as $uniqueIndexName => $errorMessage) {
            if (str_contains($driverMessage, $uniqueIndexName)) {
                return $errorMessage;
            }
        }

        return null;
    }

    /**
     * @param array<int, mixed> $errorInfo
     */
    protected function isUniqueConstraintViolation(array $errorInfo): bool
    {
        $sqlState = (string)($errorInfo[0] ?? '');

        if ($sqlState === static::SQLSTATE_POSTGRESQL_UNIQUE_VIOLATION) {
            return true;
        }

        return $sqlState === static::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION
            && (int)($errorInfo[1] ?? 0) === static::MYSQL_ERROR_CODE_DUPLICATE_ENTRY;
    }
}
