<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerFeature\Client\ProductExperienceManagement\CustomerItemNumber\Mapper;

use Generated\Shared\Transfer\CustomerItemNumberTransfer;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;

/**
 * The search query names each boost clause with a customer item number. OpenSearch returns the names of the clauses
 * that a document matched (`matched_queries`), so the result formatters get the item numbers without a second request.
 */
class CustomerItemNumberMatchNameMapper implements CustomerItemNumberMatchNameMapperInterface
{
    public const string KEY_ITEM_NUMBER = 'item_number';

    public const string KEY_SKU = 'sku';

    public const string KEY_MATCHED_LENGTH = 'matched_length';

    protected const string MATCH_NAME_PREFIX = 'customer_item_number:';

    public function __construct(protected readonly UtilEncodingServiceInterface $utilEncodingService)
    {
    }

    public function mapCustomerItemNumberTransferToMatchName(CustomerItemNumberTransfer $customerItemNumberTransfer, int $matchedLength): string
    {
        return static::MATCH_NAME_PREFIX . (string)$this->utilEncodingService->encodeJson([
            static::KEY_ITEM_NUMBER => $customerItemNumberTransfer->getItemNumberOrFail(),
            static::KEY_SKU => $customerItemNumberTransfer->getSkuOrFail(),
            static::KEY_MATCHED_LENGTH => $matchedLength,
        ]);
    }

    /**
     * @return array<string, string|int>|null
     */
    public function findSuggestionDataByMatchName(string $matchName): ?array
    {
        if (!str_starts_with($matchName, static::MATCH_NAME_PREFIX)) {
            return null;
        }

        $suggestionData = $this->utilEncodingService->decodeJson(substr($matchName, strlen(static::MATCH_NAME_PREFIX)), true);

        if (!is_array($suggestionData) || !isset($suggestionData[static::KEY_ITEM_NUMBER], $suggestionData[static::KEY_SKU], $suggestionData[static::KEY_MATCHED_LENGTH])) {
            return null;
        }

        return [
            static::KEY_ITEM_NUMBER => (string)$suggestionData[static::KEY_ITEM_NUMBER],
            static::KEY_SKU => (string)$suggestionData[static::KEY_SKU],
            static::KEY_MATCHED_LENGTH => (int)$suggestionData[static::KEY_MATCHED_LENGTH],
        ];
    }
}
