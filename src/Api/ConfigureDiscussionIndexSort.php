<?php

/*
 * This file is part of huseyinfiliz/sort-changer.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\SortChanger\Api;

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use HuseyinFiliz\SortChanger\DefaultSortResolver;

class ConfigureDiscussionIndexSort
{
    public function __construct(
        protected DefaultSortResolver $resolver
    ) {
    }

    public function __invoke(Endpoint\Index $endpoint): Endpoint\Index
    {
        return $endpoint->extractSort(function (Context $context, array $defaultExtracts, array $visibleSorts): ?array {
            /** @var array{sort: array<string, string>|null, filter?: array<string, mixed>} $defaultExtracts */
            /** @var string[] $visibleSorts */
            $requestedSort = $context->queryParam('sort');

            // Preserve any explicit sort requested by the user, API client, or tag default.
            if (is_string($requestedSort) && $requestedSort !== '') {
                return $defaultExtracts['sort'];
            }

            if (! $this->resolver->shouldApplyToFilters($defaultExtracts['filter'] ?? [])) {
                return $defaultExtracts['sort'];
            }

            $apiSort = $this->resolver->getDefaultApiSort();

            if ($apiSort === null) {
                return $defaultExtracts['sort'];
            }

            return $this->resolver->parseApiSort($apiSort, $visibleSorts) ?? $defaultExtracts['sort'];
        });
    }
}
