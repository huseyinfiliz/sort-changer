import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';
import extractText from 'flarum/common/utils/extractText';

function formatSortLabel(key: string): string {
  const translationKey = `core.lib.index_sort.${key}_button`;

  if (translationKey in app.translator.translations) {
    return extractText(app.translator.trans(translationKey));
  }

  return key.charAt(0).toUpperCase() + key.slice(1);
}

function buildSortOptions(): Record<string, string> {
  const sorts = app.data.sortMaps?.discussions ?? {};
  const options: Record<string, string> = {};

  Object.keys(sorts).forEach((key) => {
    options[key] = formatSortLabel(key);
  });

  // Preserve a previously saved sort whose providing extension is currently disabled
  // so it is not silently overwritten when saving other settings.
  const saved = app.data.settings['huseyinfiliz-sort-changer.default_sort'];

  if (typeof saved === 'string' && saved && !(saved in options)) {
    options[saved] = extractText(app.translator.trans('huseyinfiliz-sort-changer.admin.settings.sort_unavailable', { sort: saved }));
  }

  return options;
}

export default [
  new Extend.Admin()
    .tab(
      () => ({
        id: 'general',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.tabs.general'),
        icon: 'fas fa-sort',
      }),
      30
    )
    .tab(
      () => ({
        id: 'integrations',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.tabs.integrations'),
        icon: 'fas fa-puzzle-piece',
      }),
      20
    )
    .section(
      () => ({
        id: 'default_sort',
        tab: 'general',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.sections.default_sort_title'),
        description: app.translator.trans('huseyinfiliz-sort-changer.admin.sections.default_sort_description'),
        icon: 'fas fa-list-ol',
      }),
      30
    )
    .section(
      () => ({
        id: 'behavior',
        tab: 'general',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.sections.behavior_title'),
        description: app.translator.trans('huseyinfiliz-sort-changer.admin.sections.behavior_description'),
        icon: 'fas fa-thumbtack',
      }),
      20
    )
    .section(
      () => ({
        id: 'tags',
        tab: 'integrations',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.sections.tags_title'),
        description: app.translator.trans('huseyinfiliz-sort-changer.admin.sections.tags_description'),
        icon: 'fas fa-tags',
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-sort-changer.default_sort',
        section: 'default_sort',
        type: 'select',
        default: 'latest',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.default_sort_label'),
        help: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.default_sort_help'),
        options: buildSortOptions(),
      }),
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-sort-changer.pin_stickies',
        section: 'behavior',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.pin_stickies_label'),
        help: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.pin_stickies_help'),
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-sort-changer.apply_to_tags',
        section: 'tags',
        type: 'boolean',
        default: '0',
        label: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.apply_to_tags_label'),
        help: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.apply_to_tags_help'),
      }),
      10
    ),
];
