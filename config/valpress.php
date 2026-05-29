<?php

return [
    "site_url" => "https://valpress.net",
    "api_url" => "https://api.valpress.net",
    "services_url" => "https://services.valpress.net",
    "market_url" => "https://market.valpress.net",
    "docs_url" => "https://docs.valpress.net",
    "verify_ssl" => env( "VALPRESS_VERIFY_SSL", true ),
    'menu_types' => [
        'horizontal' => 'Horizontal',
        'dropdown' => 'Dropdown',
        'megamenu' => 'Mega Menu',
    ],

    'post_types' => [
        'post' => [
            'labels' => [
                'name' => 'Posts',
                'singular_name' => 'Post',
            ],
            'public' => true,
            'has_archive' => true,
            'menu_order' => 5,
            'menu_icon' => 'bi-pin-angle',
            'supports' => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
            'is_core' => true,
        ],
        'page' => [
            'labels' => [
                'name' => 'Pages',
                'singular_name' => 'Page',
            ],
            'public' => true,
            'has_archive' => false,
            'menu_order' => 6,
            'menu_icon' => 'bi-file-earmark-text',
            'supports' => [ 'title', 'editor', 'thumbnail' ],
            'is_core' => true,
        ],
    ],

    'roles' => [
        'administrator' => [
            'name' => 'Administrator',
            'permissions' => [
                'manage_options',
                'manage_users',
                'manage_roles',
                'edit_posts',
                'publish_posts',
                'delete_posts',
                'edit_others_posts',
                'delete_others_posts',
                'manage_categories',
                'manage_plugins',
                'manage_themes',
                'upload_files',
            ],
        ],
        'editor' => [
            'name' => 'Editor',
            'permissions' => [
                'edit_posts',
                'publish_posts',
                'delete_posts',
                'edit_others_posts',
                'delete_others_posts',
                'manage_categories',
                'upload_files',
            ],
        ],
        'contributor' => [
            'name' => 'Contributor',
            'permissions' => [
                'edit_posts',
                'delete_posts',
            ],
        ],
        'subscriber' => [
            'name' => 'Subscriber',
            'permissions' => [],
        ],
    ],
    'users' => [
        'administrator' => [
            'email' => 'admin@valpress.local',
            'name' => 'Administrator',
            'password' => 'admin',
        ],
    ],

    'media' => [
        /*
        |--------------------------------------------------------------------------
        | Standard Image Sizes
        |--------------------------------------------------------------------------
        |
        | Here you can define the standard image sizes that will be generated
        | when an image is uploaded to the media library.
        |
        | Each size consists of a width and height (null for proportional),
        | and a 'crop' boolean to indicate if the image should be hard-cropped.
        |
        */
        'sizes' => [
            'thumbnail' => [
                'width' => 150,
                'height' => 150,
                'crop' => true,
            ],
            'medium' => [
                'width' => 300,
                'height' => null,
                'crop' => false,
            ],
            'large' => [
                'width' => 1024,
                'height' => null,
                'crop' => false,
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Supported Mime Types for Resizing
        |--------------------------------------------------------------------------
        |
        | Only images with these mime types will be processed for resizing.
        |
        */
        'resizable_mimes' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ],
    ],
];
