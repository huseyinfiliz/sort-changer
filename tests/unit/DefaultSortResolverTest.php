<?php

/*
 * This file is part of huseyinfiliz/sort-changer.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\SortChanger\Tests\Unit;

use Flarum\Api\Resource\DiscussionResource;
use Flarum\Settings\SettingsRepositoryInterface;
use HuseyinFiliz\SortChanger\DefaultSortResolver;
use PHPUnit\Framework\TestCase;

class DefaultSortResolverTest extends TestCase
{
    /**
     * @param array<string, mixed> $settings
     * @param array<string, string> $sortMap
     */
    private function makeResolver(array $settings = [], array $sortMap = []): DefaultSortResolver
    {
        $repo = new class($settings) implements SettingsRepositoryInterface {
            /**
             * @param array<string, mixed> $values
             */
            public function __construct(private array $values)
            {
            }

            public function all(): array
            {
                return $this->values;
            }

            public function get($key, $default = null): mixed
            {
                return array_key_exists($key, $this->values) ? $this->values[$key] : $default;
            }

            public function set($key, $value): void
            {
                $this->values[$key] = $value;
            }

            public function delete($key): void
            {
                unset($this->values[$key]);
            }
        };

        $map = $sortMap ?: [
            'latest' => '-lastPostedAt',
            'top' => '-commentCount',
            'newest' => '-createdAt',
            'oldest' => 'createdAt',
            'az' => 'title',
            'za' => '-title',
        ];

        $resource = new class($map) extends DiscussionResource {
            /**
             * @param array<string, string> $map
             */
            public function __construct(private array $map)
            {
            }

            public function sortMap(): array
            {
                return $this->map;
            }
        };

        return new DefaultSortResolver($repo, $resource);
    }

    public function testDefaultSortAliasAndApiSort(): void
    {
        $default = $this->makeResolver();
        $this->assertNull($default->getDefaultSortAlias());
        $this->assertNull($default->getDefaultApiSort());
        $this->assertSame('-lastPostedAt', $default->getUnpinnedApiSort());
        $this->assertFalse($default->shouldApplyToTags());
        $this->assertTrue($default->shouldPinStickies());

        $newest = $this->makeResolver([
            DefaultSortResolver::SETTING_DEFAULT_SORT => 'newest',
            DefaultSortResolver::SETTING_APPLY_TO_TAGS => '1',
            DefaultSortResolver::SETTING_PIN_STICKIES => '',
        ]);
        $this->assertSame('newest', $newest->getDefaultSortAlias());
        $this->assertSame('-createdAt', $newest->getDefaultApiSort());
        $this->assertSame('-createdAt', $newest->getUnpinnedApiSort());
        $this->assertTrue($newest->shouldApplyToTags());
        $this->assertFalse($newest->shouldPinStickies());
    }

    public function testStaleSortAliasReturnsNullSafely(): void
    {
        $resolver = $this->makeResolver([
            DefaultSortResolver::SETTING_DEFAULT_SORT => 'removed_ext_sort',
        ]);

        $this->assertSame('removed_ext_sort', $resolver->getDefaultSortAlias());
        $this->assertNull($resolver->getDefaultApiSort());
        $this->assertNull($resolver->getUnpinnedApiSort());
    }

    public function testShouldApplyToFilters(): void
    {
        $indexOnly = $this->makeResolver([
            DefaultSortResolver::SETTING_APPLY_TO_TAGS => '0',
        ]);

        $this->assertTrue($indexOnly->shouldApplyToFilters([]));
        $this->assertTrue($indexOnly->shouldApplyToFilters(['q' => '', 'tag' => null]));
        $this->assertFalse($indexOnly->shouldApplyToFilters(['tag' => 'general']));
        $this->assertFalse($indexOnly->shouldApplyToFilters(['q' => 'flarum']));
        $this->assertFalse($indexOnly->shouldApplyToFilters(['subscription' => 'following']));
        $this->assertFalse($indexOnly->shouldApplyToFilters(['private' => true]));

        $withTags = $this->makeResolver([
            DefaultSortResolver::SETTING_APPLY_TO_TAGS => '1',
        ]);

        $this->assertTrue($withTags->shouldApplyToFilters([]));
        $this->assertTrue($withTags->shouldApplyToFilters(['tag' => 'general']));
        $this->assertFalse($withTags->shouldApplyToFilters(['tag' => 'general,support']));
        $this->assertFalse($withTags->shouldApplyToFilters(['tag' => 'general', 'q' => 'test']));
        $this->assertFalse($withTags->shouldApplyToFilters(['author' => 'alice']));
    }

    public function testParseApiSort(): void
    {
        $resolver = $this->makeResolver();
        $visible = ['lastPostedAt', 'createdAt', 'commentCount', 'title', '-lastPostedAt', '-createdAt'];

        $this->assertSame(['createdAt' => 'desc'], $resolver->parseApiSort('-createdAt', $visible));
        $this->assertSame(['createdAt' => 'asc'], $resolver->parseApiSort('createdAt', $visible));
        $this->assertSame(
            ['commentCount' => 'desc', 'title' => 'asc'],
            $resolver->parseApiSort('-commentCount,title', $visible)
        );
        $this->assertNull($resolver->parseApiSort('-unknown', $visible));
        $this->assertNull($resolver->parseApiSort('-', $visible));
        $this->assertNull($resolver->parseApiSort('', $visible));
    }
}
