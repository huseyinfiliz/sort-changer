<?php

/*
 * This file is part of huseyinfiliz/sort-changer.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\SortChanger\Tests\Integration;

use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Tags\Tag;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use HuseyinFiliz\SortChanger\DefaultSortResolver;

class SortChangerApiTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-sticky');
        $this->extension('flarum-tags');
        $this->extension('huseyinfiliz-sort-changer');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
            ],
            Tag::class => [
                ['id' => 1, 'name' => 'General', 'slug' => 'general', 'position' => 0, 'is_restricted' => false, 'default_sort' => null, 'discussion_count' => 3],
                ['id' => 2, 'name' => 'Popular', 'slug' => 'popular', 'position' => 1, 'is_restricted' => false, 'default_sort' => 'top', 'discussion_count' => 3],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Beta Oldest Sticky', 'slug' => 'beta-oldest-sticky', 'created_at' => '2026-01-01 10:00:00', 'last_posted_at' => '2026-01-02 10:00:00', 'user_id' => 2, 'first_post_id' => 1, 'last_post_id' => 1, 'last_post_number' => 1, 'comment_count' => 2, 'participant_count' => 1, 'is_sticky' => true, 'is_private' => false],
                ['id' => 2, 'title' => 'Alpha Middle Top', 'slug' => 'alpha-middle-top', 'created_at' => '2026-01-05 10:00:00', 'last_posted_at' => '2026-01-06 10:00:00', 'user_id' => 2, 'first_post_id' => 2, 'last_post_id' => 2, 'last_post_number' => 1, 'comment_count' => 10, 'participant_count' => 1, 'is_sticky' => false, 'is_private' => false],
                ['id' => 3, 'title' => 'Gamma Newest Latest', 'slug' => 'gamma-newest-latest', 'created_at' => '2026-01-10 10:00:00', 'last_posted_at' => '2026-01-12 10:00:00', 'user_id' => 2, 'first_post_id' => 3, 'last_post_id' => 3, 'last_post_number' => 1, 'comment_count' => 5, 'participant_count' => 1, 'is_sticky' => false, 'is_private' => false],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
                ['discussion_id' => 2, 'tag_id' => 1],
                ['discussion_id' => 3, 'tag_id' => 1],
                ['discussion_id' => 1, 'tag_id' => 2],
                ['discussion_id' => 2, 'tag_id' => 2],
                ['discussion_id' => 3, 'tag_id' => 2],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'created_at' => '2026-01-01 10:00:00', 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>First</p></t>', 'is_private' => false],
                ['id' => 2, 'discussion_id' => 2, 'number' => 1, 'created_at' => '2026-01-05 10:00:00', 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>Second</p></t>', 'is_private' => false],
                ['id' => 3, 'discussion_id' => 3, 'number' => 1, 'created_at' => '2026-01-10 10:00:00', 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>Third</p></t>', 'is_private' => false],
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $query
     * @return string[]
     */
    private function discussionIds(array $query = []): array
    {
        $request = $this->request('GET', '/api/discussions');

        if ($query !== []) {
            $request = $request->withQueryParams($query);
        }

        $response = $this->send($request);
        $this->assertSame(200, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);

        return array_map(fn (array $item): string => (string) $item['id'], $payload['data'] ?? []);
    }

    public function testDefaultSortAppliesWithStickiesPinned(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'newest');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '1');

        $this->assertSame(['1', '3', '2'], $this->discussionIds());
    }

    public function testDefaultSortAppliesWithoutPinningWhenDisabled(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'newest');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');

        $this->assertSame(['3', '2', '1'], $this->discussionIds());
    }

    public function testLatestCanUnpinStickiesWhenPinStickiesDisabled(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'latest');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');

        $this->assertSame(['3', '2', '1'], $this->discussionIds());
    }

    public function testExplicitSortOverridesConfiguredDefault(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'oldest');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '1');

        $this->assertSame(['2', '3', '1'], $this->discussionIds(['sort' => '-commentCount']));
        $this->assertSame(['3', '2', '1'], $this->discussionIds(['sort' => '-lastPostedAt']));
    }

    public function testAzSort(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'az');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');

        $this->assertSame(['2', '1', '3'], $this->discussionIds());
    }

    public function testZaSort(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'za');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');

        $this->assertSame(['3', '1', '2'], $this->discussionIds());
    }

    public function testTopSort(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'top');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');

        $this->assertSame(['2', '3', '1'], $this->discussionIds());
    }

    public function testStaleSortAliasFallsBackSafely(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'removed_ext_sort');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '1');

        $this->assertSame(['1', '3', '2'], $this->discussionIds());
    }

    public function testTagsUntouchedWhenApplyToTagsDisabled(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'oldest');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');
        $this->setting(DefaultSortResolver::SETTING_APPLY_TO_TAGS, '0');

        $this->assertSame(['1', '3', '2'], $this->discussionIds(['filter' => ['tag' => 'general']]));
    }

    public function testTagsInheritDefaultAndRespectTagOverrideWhenEnabled(): void
    {
        $this->setting(DefaultSortResolver::SETTING_DEFAULT_SORT, 'oldest');
        $this->setting(DefaultSortResolver::SETTING_PIN_STICKIES, '0');
        $this->setting(DefaultSortResolver::SETTING_APPLY_TO_TAGS, '1');

        $this->assertSame(['1', '2', '3'], $this->discussionIds(['filter' => ['tag' => 'general']]));
        // Tag with explicit default_sort="top" is passed explicitly by Content\Tag;
        // flarum/sticky pins sticky discussion 1 when viewing a tag in its own default sort.
        $this->assertSame(['1', '2', '3'], $this->discussionIds(['filter' => ['tag' => 'popular'], 'sort' => '-commentCount']));
    }
}
