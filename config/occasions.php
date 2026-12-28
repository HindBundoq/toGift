<?php

return [
    // Ordered public occasions shown in the storefront.
    'featured' => [
        'ramadan', 'eid-al-fitr', 'eid-al-adha', 'christmas',
        'valentines-day', 'mothers-day', 'independence-day', 'graduation-season',
    ],

    // The homepage works out "today" in this timezone.
    'timezone' => 'Asia/Amman',

    // Shopping window for a dated occasion: days before and after its date.
    'season_windows' => [
        'default' => ['before' => 30, 'after' => 0],
        'christmas' => ['before' => 45, 'after' => 0],
        'ramadan' => ['before' => 45, 'after' => 29],
        'eid-al-fitr' => ['before' => 21, 'after' => 2],
        'eid-al-adha' => ['before' => 21, 'after' => 3],
        'independence-day' => ['before' => 21, 'after' => 0],
        'graduation-season' => ['before' => 30, 'after' => 60],
    ],

    // Priority for legacy personal occasion consumers, separate from public browsing.
    'evergreen_priority' => ['birthday', 'graduation', 'wedding', 'engagement', 'wedding-anniversary', 'new-baby'],

    'icons' => [
        'christmas' => 'tree',
        'ramadan' => 'moon-stars',
        'new-year' => 'stars',
        'independence-day' => 'flag',
        'valentines-day' => 'heart',
        'mothers-day' => 'flower1',
        'eid-al-fitr' => 'moon-stars',
        'teachers-day' => 'book',
        'eid-al-adha' => 'gift',
        'palm-sunday' => 'flower2',
        'jordanian-flag-day' => 'flag',
        'graduation-season' => 'mortarboard',
    ],
];
