<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Writer;

use ArrayObject;
use Closure;
use Generated\Shared\Transfer\CustomerItemNumberCollectionResponseTransfer;
use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Generated\Shared\Transfer\ErrorCollectionTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Propel\Runtime\Exception\PropelException;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use SprykerFeature\Shared\ProductExperienceManagement\ProductExperienceManagementConfig as SharedProductExperienceManagementConfig;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Error\CustomerItemNumberErrorCreatorInterface;
use SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Exception\CustomerItemNumberWriteFailedException;

class CustomerItemNumberCollectionPersister implements CustomerItemNumberCollectionPersisterInterface
{
    use TransactionTrait;

    public function __construct(
        protected UniqueConstraintViolationCheckerInterface $uniqueConstraintViolationChecker,
        protected CustomerItemNumberErrorCreatorInterface $customerItemNumberErrorCreator,
    ) {
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     * @param \Closure(\Generated\Shared\Transfer\CustomerItemNumberTransfer): (\Generated\Shared\Transfer\CustomerItemNumberTransfer|null) $writeCallback
     */
    public function persist(
        ArrayObject $customerItemNumberTransfers,
        ErrorCollectionTransfer $errorCollectionTransfer,
        ?bool $isTransactional,
        Closure $writeCallback,
    ): CustomerItemNumberCollectionResponseTransfer {
        $customerItemNumberCollectionResponseTransfer = (new CustomerItemNumberCollectionResponseTransfer())
            ->setCustomerItemNumbers($customerItemNumberTransfers)
            ->setErrors($errorCollectionTransfer->getErrors());

        if ($isTransactional !== false) {
            return $this->persistTransactional($customerItemNumberCollectionResponseTransfer, $writeCallback);
        }

        return $this->persistEachItem($customerItemNumberCollectionResponseTransfer, $writeCallback);
    }

    /**
     * @param \Closure(\Generated\Shared\Transfer\CustomerItemNumberTransfer): (\Generated\Shared\Transfer\CustomerItemNumberTransfer|null) $writeCallback
     */
    protected function persistTransactional(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        Closure $writeCallback,
    ): CustomerItemNumberCollectionResponseTransfer {
        if ($customerItemNumberCollectionResponseTransfer->getErrors()->count() > 0) {
            return $customerItemNumberCollectionResponseTransfer;
        }

        $customerItemNumberTransfers = $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->getArrayCopy();

        try {
            $persistedCustomerItemNumberTransfers = $this->getTransactionHandler()->handleTransaction(
                fn (): array => $this->executePersistTransaction($customerItemNumberTransfers, $writeCallback),
            );
        } catch (CustomerItemNumberWriteFailedException $exception) {
            return $customerItemNumberCollectionResponseTransfer->addError($this->createWriteFailedError($exception));
        }

        return $customerItemNumberCollectionResponseTransfer->setCustomerItemNumbers(new ArrayObject($persistedCustomerItemNumberTransfers));
    }

    /**
     * @param \Closure(\Generated\Shared\Transfer\CustomerItemNumberTransfer): (\Generated\Shared\Transfer\CustomerItemNumberTransfer|null) $writeCallback
     */
    protected function persistEachItem(
        CustomerItemNumberCollectionResponseTransfer $customerItemNumberCollectionResponseTransfer,
        Closure $writeCallback,
    ): CustomerItemNumberCollectionResponseTransfer {
        $failedEntityIdentifiers = $this->extractFailedEntityIdentifiers($customerItemNumberCollectionResponseTransfer->getErrors());
        $customerItemNumberTransfers = $customerItemNumberCollectionResponseTransfer->getCustomerItemNumbers()->getArrayCopy();

        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            if (isset($failedEntityIdentifiers[(string)$index])) {
                continue;
            }

            try {
                $persistedCustomerItemNumberTransfers = $this->getTransactionHandler()->handleTransaction(
                    fn (): array => $this->executePersistTransaction([$index => $customerItemNumberTransfer], $writeCallback),
                );
            } catch (CustomerItemNumberWriteFailedException $exception) {
                $customerItemNumberCollectionResponseTransfer->addError($this->createWriteFailedError($exception));

                continue;
            }

            $customerItemNumberTransfers[$index] = $persistedCustomerItemNumberTransfers[$index];
        }

        return $customerItemNumberCollectionResponseTransfer->setCustomerItemNumbers(new ArrayObject($customerItemNumberTransfers));
    }

    /**
     * @param array<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer> $customerItemNumberTransfers
     * @param \Closure(\Generated\Shared\Transfer\CustomerItemNumberTransfer): (\Generated\Shared\Transfer\CustomerItemNumberTransfer|null) $writeCallback
     *
     * @return array<array-key, \Generated\Shared\Transfer\CustomerItemNumberTransfer>
     */
    protected function executePersistTransaction(array $customerItemNumberTransfers, Closure $writeCallback): array
    {
        foreach ($customerItemNumberTransfers as $index => $customerItemNumberTransfer) {
            $customerItemNumberTransfers[$index] = $this->executeWriteCallback($index, $customerItemNumberTransfer, $writeCallback);
        }

        return $customerItemNumberTransfers;
    }

    /**
     * @param \Closure(\Generated\Shared\Transfer\CustomerItemNumberTransfer): (\Generated\Shared\Transfer\CustomerItemNumberTransfer|null) $writeCallback
     *
     * @throws \Propel\Runtime\Exception\PropelException
     * @throws \SprykerFeature\Zed\ProductExperienceManagement\Business\CustomerItemNumber\Exception\CustomerItemNumberWriteFailedException
     */
    protected function executeWriteCallback(
        int|string $index,
        CustomerItemNumberTransfer $customerItemNumberTransfer,
        Closure $writeCallback,
    ): CustomerItemNumberTransfer {
        try {
            $persistedCustomerItemNumberTransfer = $writeCallback($customerItemNumberTransfer);
        } catch (PropelException $exception) {
            $errorMessage = $this->uniqueConstraintViolationChecker->findUniqueConstraintViolationErrorMessage($exception);

            if ($errorMessage === null) {
                throw $exception;
            }

            throw new CustomerItemNumberWriteFailedException($index, $errorMessage, $exception);
        }

        if ($persistedCustomerItemNumberTransfer === null) {
            throw new CustomerItemNumberWriteFailedException($index, SharedProductExperienceManagementConfig::CUSTOMER_ITEM_NUMBER_ERROR_MESSAGE_NOT_FOUND);
        }

        return $persistedCustomerItemNumberTransfer;
    }

    /**
     * @param \ArrayObject<array-key, \Generated\Shared\Transfer\ErrorTransfer> $errorTransfers
     *
     * @return array<string, bool>
     */
    protected function extractFailedEntityIdentifiers(ArrayObject $errorTransfers): array
    {
        $failedEntityIdentifiers = [];

        foreach ($errorTransfers as $errorTransfer) {
            $failedEntityIdentifiers[(string)$errorTransfer->getEntityIdentifier()] = true;
        }

        return $failedEntityIdentifiers;
    }

    protected function createWriteFailedError(CustomerItemNumberWriteFailedException $exception): ErrorTransfer
    {
        return $this->customerItemNumberErrorCreator->createError(
            $exception->getEntityIdentifier(),
            $exception->getErrorMessage(),
        );
    }
}
