<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Expander;

interface CustomerItemNumberCompletionExpanderInterface
{
    /**
     * @param mixed $completion Result of the completion formatter: `list<string>`.
     * @param mixed $searchResult Raw search result; only an Elastica `ResultSet` carries the matched queries.
     */
    public function expandCompletion(mixed $completion, mixed $searchResult): mixed;
}
