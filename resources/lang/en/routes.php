<?php

return [
    'category' => 'products/{category?}',
    'news' => 'news',
    'products' => 'products/{category}/{product}',
    'projects_index' => 'projects',
    'projects' => 'projects/{project}',
    'view' => 'view/{id}', // we add a route parameter
    'contacts' => 'contacts',  // we add a route parameter
    'shop' => 'shop/{location}',  // we add a route parameter
    'courses' => 'courses',
    // other translated routes
];
