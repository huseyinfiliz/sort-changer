<?php

/*
 * This file is part of huseyinfiliz/sort-changer.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\SortChanger;

use Flarum\Api\Resource\DiscussionResource;
use Flarum\Settings\SettingsRepositoryInterface;

class DefaultSortResolver
{
    public const SETTING_DEFAULT_SORT = 'huseyinfiliz-sort-changer.default_sort';
    public const SETTING_APPLY_TO_TAGS = 'huseyinfiliz-sort-changer.apply_to_tags';
    public const SETTING_PIN_STICKIES = 'huseyinfiliz-sort-changer.pin_stickies';

    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected DiscussionResource $discussions
    ) {
    }

    /**
     * Return the configured default sort alias, or null when core's "latest" default applies.
     */
    public function getDefaultSortAlias(): ?string
    {
        $alias = $this->settings->get(self::SETTING_DEFAULT_SORT);

        if (! is_string($alias) || $alias === '' || $alias === 'latest') {
            return null;
        }

        return $alias;
    }

    public function shouldApplyToTags(): bool
    {
        return (bool) $this->settings->get(self::SETTING_APPLY_TO_TAGS, false);
    }

    public function shouldPinStickies(): bool
    {
        return (bool) $this->settings->get(self::SETTING_PIN_STICKIES, true);
    }

    /**
     * Resolve the configured alias to its API sort string via DiscussionResource::sortMap().
     * Returns null if the alias is no longer registered (e.g. its extension was disabled).
     */
    public function getDefaultApiSort(): ?string
    {
        $alias = $this->getDefaultSortAlias();

        if ($alias === null) {
            return null;
        }

        return $this->resolveSortAlias($alias);
    }

    /**
     * Resolve the configured alias (including "latest") to its API sort string.
     * Used when "Keep stickied discussions on top" is disabled so even the core
     * "latest" order is sent explicitly and skips sticky pinning.
     */
    public function getUnpinnedApiSort(): ?string
    {
        $alias = $this->settings->get(self::SETTING_DEFAULT_SORT);

        if (! is_string($alias) || $alias === '') {
            $alias = 'latest';
        }

        return $this->resolveSortAlias($alias);
    }

    private function resolveSortAlias(string $alias): ?string
    {
        $apiSort = $this->discussions->sortMap()[$alias] ?? null;

        return is_string($apiSort) && $apiSort !== '' ? $apiSort : null;
    }

    /**
     * Determine whether the default sort should apply to a discussion listing with the given filters.
     *
     * @param array<string, mixed> $filters
     */
    public function shouldApplyToFilters(array $filters): bool
    {
        $active = array_filter(
            $filters,
            fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []
        );

        if ($active === []) {
            return true;
        }

        if (
            $this->shouldApplyToTags()
            && array_keys($active) === ['tag']
            && is_string($active['tag'])
            && ! str_contains($active['tag'], ',')
        ) {
            return true;
        }

        return false;
    }

    /**
     * Parse an API sort string (e.g. "-createdAt") into the array format expected by SearchCriteria,
     * verifying every field is currently visible on the endpoint.
     *
     * @param string[] $visibleSorts
     * @return array<string, 'asc'|'desc'>|null
     */
    public function parseApiSort(string $apiSort, array $visibleSorts): ?array
    {
        $sort = [];

        foreach (explode(',', $apiSort) as $field) {
            if ($field === '' || $field === '-') {
                return null;
            }

            if (str_starts_with($field, '-')) {
                $name = substr($field, 1);
                $direction = 'desc';
            } else {
                $name = $field;
                $direction = 'asc';
            }

            if (! in_array($name, $visibleSorts, true)) {
                return null;
            }

            $sort[$name] = $direction;
        }

        return $sort;
    }
}
