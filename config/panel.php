<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Panel Route Prefix & Middleware
    |--------------------------------------------------------------------------
    |
    | Set prefix to '' if you want the panel mounted at the root URL.
    |
    */
    'prefix' => env('GAMINO_PANEL_PREFIX', 'admin'),

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Authenticatable User Model
    |--------------------------------------------------------------------------
    */
    'user_model' => env('GAMINO_PANEL_USER_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | Built-in Panel Modules
    |--------------------------------------------------------------------------
    |
    | Core is always enabled. Toggle any of the built-in modules below.
    |
    */
    'modules' => [
        'auth' => true,
        'dashboard' => true,
        'users' => true,
        'media' => true,
        'menus' => true,
        'settings' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Value & ID Encoding Settings
    |--------------------------------------------------------------------------
    */
    'encoding' => [
        'enabled' => (bool) env('CORE_ENCODE_IDS', false),
        'key' => env('CORE_ENCODE_KEY'),
        'prefix' => (string) env('CORE_ENCODE_PREFIX', ''),
        'strict' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme & Accent Color Settings
    |--------------------------------------------------------------------------
    |
    | default_mode:   'light' | 'dark'
    | default_accent: indigo, royal, cobalt, sky, cyan, ocean, teal, emerald,
    |                 green, forest, lime, olive, amber, gold, orange, coral,
    |                 red, crimson, rose, pink, fuchsia, purple, violet, slate
    |
    */
    'theme' => [
        'default_mode' => env('CORE_THEME_MODE', 'light'),
        'default_accent' => env('CORE_THEME_ACCENT', 'indigo'),
        'allow_user_accent_switch' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tab Navigation Settings
    |--------------------------------------------------------------------------
    |
    | default_orientation: 'vertical' | 'horizontal'
    | sticky:              Keep vertical tab card sticky on desktop scroll
    | sidebar_cols:        Bootstrap grid classes for vertical tabs column
    | content_cols:        Bootstrap grid classes for vertical content column
    |
    */
    'tabs' => [
        'default_orientation' => env('CORE_TABS_ORIENTATION', 'vertical'),
        'sticky' => (bool) env('CORE_TABS_STICKY', true),
        'sidebar_cols' => 'col-12 col-lg-3',
        'content_cols' => 'col-12 col-lg-9',
    ],

    /*
    |--------------------------------------------------------------------------
    | Built-in Documentation Viewer
    |--------------------------------------------------------------------------
    */
    'docs' => [
        'enabled' => true,
    ],
];
