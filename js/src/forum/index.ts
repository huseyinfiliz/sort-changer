import { extend, override } from 'flarum/common/extend';
import app from 'flarum/forum/app';
import DiscussionListState from 'flarum/forum/states/DiscussionListState';
import GlobalSearchState from 'flarum/forum/states/GlobalSearchState';

const isSameSlug = (a: string, b: string): boolean => a.localeCompare(b, undefined, { sensitivity: 'base' }) === 0;

function getConfiguredDefaultSort(): string | undefined {
  const sort = app.forum.attribute<string>('sortChangerDefaultSort');

  return sort && sort !== 'latest' && sort in app.discussions.sortMap() ? sort : undefined;
}

function hasActiveFilters(filter: unknown): boolean {
  if (!filter || typeof filter !== 'object') return false;

  return Object.values(filter as Record<string, unknown>).some((value) => {
    if (Array.isArray(value)) return value.length > 0;

    return value !== null && value !== undefined && value !== '';
  });
}

function hasTagOwnDefaultSort(slug: string): boolean {
  const storeTag = app.store.all('tags').find((tag) => {
    const tagSlug = tag.attribute<string>('slug');

    return typeof tagSlug === 'string' && isSameSlug(tagSlug, slug);
  });

  const preloadedDefaultSort = !storeTag
    ? ((app.data as { apiDocument?: { included?: Array<{ type?: string; attributes?: Record<string, unknown> }> } }).apiDocument?.included?.find(
        ({ type, attributes }) => type === 'tags' && typeof attributes?.slug === 'string' && isSameSlug(attributes.slug, slug)
      )?.attributes?.defaultSort as string | null | undefined)
    : undefined;

  const defaultSort = storeTag ? storeTag.attribute<string | null>('defaultSort') : preloadedDefaultSort;

  return Boolean(defaultSort && defaultSort in app.discussions.sortMap());
}

function isManagedRoute(q: unknown, filter: unknown, tags: unknown): boolean {
  if (q || hasActiveFilters(filter)) return false;

  const routeName = app.current.get('routeName');

  if (routeName === 'index' && !tags) {
    return true;
  }

  if (
    routeName === 'tag' &&
    app.forum.attribute<boolean>('sortChangerApplyToTags') &&
    typeof tags === 'string' &&
    tags !== '' &&
    !tags.includes(',') &&
    !hasTagOwnDefaultSort(tags)
  ) {
    return true;
  }

  return false;
}

app.initializers.add('huseyinfiliz-sort-changer', () => {
  // Tell IndexPage and GlobalSearchState which sort corresponds to the clean URL.
  override(GlobalSearchState.prototype, 'defaultSort', function (this: GlobalSearchState, original) {
    const sticky = this.stickyParams();
    const tags = m.route.param('tags');

    if (isManagedRoute(sticky.q, sticky.filter, tags)) {
      const defaultSort = getConfiguredDefaultSort();

      if (defaultSort) {
        return defaultSort;
      }
    }

    return original();
  });

  // Populate params.sort when none is explicitly set so DiscussionListItem displays
  // the matching metadata (createdAt for newest/oldest, reply count for top) and
  // pusher skips irrelevant "new activity" banners.
  extend(GlobalSearchState.prototype, 'params', function (params) {
    if (params.sort) return;

    const tags = params.tags ?? m.route.param('tags');

    if (isManagedRoute(params.q, params.filter, tags)) {
      const defaultSort = getConfiguredDefaultSort();

      if (defaultSort) {
        params.sort = defaultSort;
      }
    }
  });

  // When stickies should remain pinned, omit `sort` from the API request on the
  // configured default view so the server treats it as `$sortIsDefault = true`.
  extend(DiscussionListState.prototype, 'requestParams', function (this: DiscussionListState, params) {
    if (!app.forum.attribute<boolean>('sortChangerPinStickies')) return;

    const defaultSort = getConfiguredDefaultSort();

    if (!defaultSort || this.params.sort !== defaultSort || this.params.q) return;

    const routeName = app.current.get('routeName');
    const filterEntries = Object.entries((params.filter as Record<string, unknown>) ?? {}).filter(([, value]) => {
      if (Array.isArray(value)) return value.length > 0;

      return value !== null && value !== undefined && value !== '';
    });

    const isUnfilteredIndex = routeName === 'index' && !this.params.tags && filterEntries.length === 0;
    const isEligibleTag =
      routeName === 'tag' &&
      app.forum.attribute<boolean>('sortChangerApplyToTags') &&
      typeof this.params.tags === 'string' &&
      this.params.tags !== '' &&
      !this.params.tags.includes(',') &&
      !hasTagOwnDefaultSort(this.params.tags) &&
      filterEntries.length === 1 &&
      filterEntries[0][0] === 'tag';

    if (isUnfilteredIndex || isEligibleTag) {
      delete params.sort;
    }
  });
});
