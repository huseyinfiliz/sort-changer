import Extend from 'flarum/common/extenders';
import app from 'flarum/admin/app';

export default [
  new Extend.Admin().setting(() => ({
    setting: 'huseyinfiliz-sort-changer.default_sort',
    label: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.default_sort_label'),
    type: 'select',
    options: {
      latest: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.sort_latest'),
      top: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.sort_top'),
      newest: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.sort_newest'),
      oldest: app.translator.trans('huseyinfiliz-sort-changer.admin.settings.sort_oldest'),
    },
    default: 'latest',
  })),
];
