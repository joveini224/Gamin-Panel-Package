<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Panel Locale
    |--------------------------------------------------------------------------
    */
    'default' => env('APP_LOCALE', 'fa'),

    /*
    |--------------------------------------------------------------------------
    | Multi-language Content Mode
    |--------------------------------------------------------------------------
    | Set to false for single-language sites (hides language switchers in forms).
    | Can also be toggled dynamically from Settings -> System.
    */
    'multilingual' => (bool) env('CONTENT_MULTILINGUAL', false),

    /*
    |--------------------------------------------------------------------------
    | Supported Panel Locales
    |--------------------------------------------------------------------------
    | Add any new language here (e.g. 'ar', 'tr', 'de') along with its
    | translation files under Modules/{Module}/lang/{locale}/.
    | Supported built-in SVG flags: ir, gb, us, sa, tr, de, fr, es.
    */
    'supported' => [
        'fa' => [
            'name' => 'Persian',
            'native' => 'فارسی',
            'code' => 'FA',
            'dir' => 'rtl',
            'flag' => 'ir',
            'calendar' => 'jalali',
        ],
        'en' => [
            'name' => 'English',
            'native' => 'English',
            'code' => 'EN',
            'dir' => 'ltr',
            'flag' => 'gb',
            'calendar' => 'gregorian',
        ],
    ],
];
