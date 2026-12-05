<?php

return [
    'app' => [
        'name' => 'eraCms',
        'legal' => 'eraCms Framework',
        'address' => '8 eraCms Street',
        'locality' => 'Bergamo - Italy',
        'lat' => '45.612310',
        'lng' => '9.694187',
        'phone' => '+39 ',
        'fax' => '+39',
        'vat' => 'XXXXXXXXX',
        'email' => env('ERACMS_CONTACT_EMAIL', 'hello@magutti.com'),
        'email_order' => env('ERACMS_ORDER_EMAIL', 'hello@magutti.com'),
    ],
    'email' => [
        'footer' => 'Questo messaggio è stato inviato da un indirizzo email utilizzato solo per le notifiche e non abilitato alla ricezione. Si prega di non rispondere a questo messaggio.',
    ],
    'navigation' => [
        // Pages whose menu entry stands out as a call to action.
        'featured_page_ids' => [28],
        // Show the "Site" and "Support" link columns in the footer.
        'footer_menus' => true,
    ],
    // PHP date format of the dates shown on the site (news, courses).
    'date_format' => 'd.m.Y',
    // Share channels shown on pages and news, in this order: linkedin, facebook, email, copy_link.
    'share' => ['linkedin', 'facebook', 'email', 'copy_link'],
    'pagination' => [
        'news_index' => 4,
    ],
    'catalog' => [
        'related_products' => 4,
    ],
    'images' => [
        'gallery' => '1',
        'slider' => '2',
        'bottom' => '3',
    ],
    'auth' => [
        'default_page' => 'login',
    ],
    // FontAwesome or MaterialIcons
    'icons' => 'fa',    // 'icons' => 'mi',
];
