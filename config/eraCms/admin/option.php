<?php

return [
    // Search result preview presentation only; SEO input warning lengths remain in seotools.
    'seo_preview' => ['title' => 62, 'description' => 160],

    'title' => 'eraCms',
    'email' => env('ERACMS_ADMIN_EMAIL', 'hello@magutti.com'),
    'sidebar' => [
        'show-add' => 0,
    ],
    'action-bar' => [
        'show-labels' => 0,
    ],
    'list' => [
        'show-labels' => 0,
        'show-bool-labels' => 0,
        'show-bool-icons' => 1,
    ],
    // Default width of manual order (`sort`) fields; a list column `class` or a SortObject option overrides it.
    'sort' => [
        'list-class' => 'w-20',
        'form-class' => 'col-span-4 sm:col-span-2 lg:col-span-1',
    ],
    // Icon set for the admin panel, independent from the website one
    'icons' => 'fa',
    // Decorative icon tiles on the login brand panel, laid out 5 per row
    'login-mosaic' => [
        'newspaper', 'cube', 'cart-shopping', 'image', 'users',
        'bullhorn', 'tags', 'envelope', 'graduation-cap', 'gift',
        'truck', 'building', 'question', 'file', 'share-nodes',
        'percent', 'gears', 'diagram-project', 'credit-card', 'envelope-open-text',
    ],
    'path' => env('ERACMS_ADMIN_PATH', 'admin-era'),
    'model' => 'App\\Models\\',
    'crud-resource' => 'App\\eraCms\\Domain\\Admin\\Resource\\',
];
