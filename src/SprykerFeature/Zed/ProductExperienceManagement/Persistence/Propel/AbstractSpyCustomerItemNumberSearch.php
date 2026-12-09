<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Zed\ProductExperienceManagement\Persistence\Propel;

use LogicException;
use Orm\Zed\ProductExperienceManagement\Persistence\Base\SpyCustomerItemNumberSearch as BaseSpyCustomerItemNumberSearch;

abstract class AbstractSpyCustomerItemNumberSearch extends BaseSpyCustomerItemNumberSearch
{
    protected ?string $keySuffix = null;

    public function setKeySuffix(string $keySuffix): static
    {
        $this->keySuffix = $keySuffix;

        return $this;
    }

    /**
     * @throws \LogicException
     */
    public function getKeySuffix(): string
    {
        if ($this->keySuffix === null || $this->keySuffix === '') {
            throw new LogicException('The key suffix must be set before a customer item number search entity is saved.');
        }

        return $this->keySuffix;
    }
}
