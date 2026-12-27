<?php

return [
    // Ordered public occasions shown in the storefront.
    'featured' => [
        'christmas',
        'ramadan',
        'new-year',
        'independence-day',
        'valentines-day',
        'mothers-day',
        'eid-al-fitr',
        'teachers-day',
        'eid-al-adha',
        'palm-sunday',
        'jordanian-flag-day',
    ],

    // The homepage works out "today" in this timezone.
    'timezone' => 'Asia/Amman',

    // Homepage shopping window for a dated occasion: days before and after its date.
    'season_windows' => [
        'default' => ['before' => 30, 'after' => 0],
        'christmas' => ['before' => 45, 'after' => 0],
        'ramadan' => ['before' => 21, 'after' => 29],
        'eid-al-fitr' => ['before' => 21, 'after' => 2],
        'eid-al-adha' => ['before' => 21, 'after' => 3],
    ],

    // Year-round (undated, personal) occasions listed first on the homepage.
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
    ],
];
