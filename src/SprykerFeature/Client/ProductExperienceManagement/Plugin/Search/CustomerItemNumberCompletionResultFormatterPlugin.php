<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\Plugin\Search;

use Spryker\Client\Kernel\AbstractPlugin;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;

/**
 * @method \SprykerFeature\Client\ProductExperienceManagement\ProductExperienceManagementFactory getFactory()
 */
class CustomerItemNumberCompletionResultFormatterPlugin extends AbstractPlugin implements ResultFormatterPluginInterface
{
    /**
     * {@inheritDoc}
     * - Decorates the given completion result formatter, for example `CompletionResultFormatterPlugin`.
     *
     * @api
     */
    public function __construct(protected readonly ResultFormatterPluginInterface $completionResultFormatterPlugin)
    {
    }

    /**
     * {@inheritDoc}
     * - Returns the name of the decorated completion result formatter, so the result keeps its key.
     *
     * @api
     */
    public function getName(): string
    {
        return (string)$this->completionResultFormatterPlugin->getName();
    }

    /**
     * {@inheritDoc}
     * - Formats the result with the decorated completion result formatter.
     * - Puts the customer item numbers that matched `CustomerItemNumberSearchQueryExpanderPlugin` in front of the completion terms:
     *   the exact match first, then the prefix matches in natural order. A term that differs only in letter case is shown once.
     * - Reads the item numbers from the named queries of the suggestion top hits: no extra search or storage request.
     * - Returns the decorated result unchanged when nothing matched.
     *
     * @api
     *
     * @param mixed $searchResult
     * @param array<string, mixed> $requestParameters
     */
    public function formatResult($searchResult, array $requestParameters = []): mixed
    {
        return $this->getFactory()
            ->createCustomerItemNumberCompletionExpander()
            ->expandCompletion(
                $this->completionResultFormatterPlugin->formatResult($searchResult, $requestParameters),
                $searchResult,
            );
    }
}
