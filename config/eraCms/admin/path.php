<?php

return [
    'repository' => env('ASSET_PUBLIC_PATH', '').'media/',
    'img_repository' => env('ASSET_PUBLIC_PATH', '').'media/images/',
    'img_save' => env('ASSET_PUBLIC_PATH', '').'media/images/cache/',
    'doc_repository' => env('ASSET_PUBLIC_PATH', '').'media/docs/',
    'video_repository' => env('ASSET_PUBLIC_PATH', '').'media/video/',
    'users_repository' => env('ASSET_PUBLIC_PATH', '').'media/users/',

    'media_img_repository' => env('ASSET_PUBLIC_PATH', '').'media/images/',
    'media_doc_repository' => env('ASSET_PUBLIC_PATH', '').'media/docs/',
    'media_video_repository' => env('ASSET_PUBLIC_PATH', '').'media/video/',

    'cms' => env('ASSET_PUBLIC_PATH', '').'cms/',
    'cms_assets' => env('ASSET_PUBLIC_PATH', '').'cms/',
    'cms_js' => env('ASSET_PUBLIC_PATH', '').'cms/js/',
    'cms_css' => env('ASSET_PUBLIC_PATH', '').'cms/css/',

    'assets' => env('ASSET_PUBLIC_PATH', ''),
    'common_js' => env('ASSET_PUBLIC_PATH', '').'js/',
    'js_vendor' => env('ASSET_PUBLIC_PATH', '').'js/vendor/',
    'plugins' => env('ASSET_PUBLIC_PATH', '').'plugins/',
    'css_vendor' => env('ASSET_PUBLIC_PATH', '').'css/vendor/',

    'user_upload' => 'upload/',

    'export_data' => 'export/',
    'shared' => 'shared_data/',
];
