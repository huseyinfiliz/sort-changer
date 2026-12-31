<?php

/*
 * This file is part of huseyinfiliz/sort-changer.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\SortChanger;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Extend;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Settings())
        ->default(DefaultSortResolver::SETTING_DEFAULT_SORT, 'latest')
        ->default(DefaultSortResolver::SETTING_APPLY_TO_TAGS, false)
        ->default(DefaultSortResolver::SETTING_PIN_STICKIES, true)
        ->serializeToForum('sortChangerDefaultSort', DefaultSortResolver::SETTING_DEFAULT_SORT, 'strval', 'latest')
        ->serializeToForum('sortChangerApplyToTags', DefaultSortResolver::SETTING_APPLY_TO_TAGS, 'boolval', false)
        ->serializeToForum('sortChangerPinStickies', DefaultSortResolver::SETTING_PIN_STICKIES, 'boolval', true),

    (new Extend\ApiResource(DiscussionResource::class))
        ->endpoint(Endpoint\Index::class, Api\ConfigureDiscussionIndexSort::class),

    (new Extend\Middleware('api'))
        ->add(Middleware\InjectUnpinnedDefaultSort::class),
];
