<?php

/*
 * A trimmed config/eraCms/admin/list.php for tests: the shipped shape and models, no hidden
 * flags, so navigation and installer tests do not depend on what an installation hides.
 */
return [
    'groups' => [
        'cms' => ['label' => 'admin.label.cms_group'],
        'shop' => ['label' => 'admin.label.shop_group'],
        'users' => ['label' => 'admin.label.users_group'],
        'communications' => ['label' => 'admin.label.communications_group', 'startClosed' => true],
        'example' => ['label' => 'admin.label.example_group'],
        'media' => ['label' => 'admin.label.media_group'],
        'admincms' => ['label' => 'admin.label.admincms_group'],
    ],
    'section' => [
        'articles' => [
            'model' => 'Article',
            'title' => 'Pages',
            'icon' => 'newspaper',
            'section' => 'cms',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                    'submodel' => [
                        'news' => [],
                        'tags' => [],
                    ],
                ],
            ],
        ],
        'news' => [
            'model' => 'News',
            'title' => 'News',
            'icon' => 'bullhorn',
            'section' => 'cms',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'tags' => [
            'model' => 'Tag',
            'title' => 'TagsNews',
            'icon' => 'tag',
            'section' => 'cms',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'projects' => [
            'model' => 'Project',
            'title' => 'Project',
            'icon' => 'project-diagram',
            'section' => 'cms',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'submodel' => [
                        'categories' => [],
                    ],
                ],
            ],
        ],
        'products' => [
            'model' => 'Product',
            'title' => 'Product',
            'icon' => 'cube',
            'section' => 'shop',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => 1,
                    'submodel' => [
                        'categories' => [],
                        'productattributes' => [],
                        'productattributegrouptypes' => [],
                    ],
                ],
            ],
        ],
        'categories' => [
            'model' => 'Category',
            'title' => 'Product Categories',
            'icon' => 'folder',
            'section' => 'shop',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'productattributes' => [
            'model' => 'ProductAttribute',
            'title' => 'attribute_values',
            'icon' => 'asterisk',
            'section' => 'shop',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'productattributegrouptypes' => [
            'model' => 'ProductAttributeGroupType',
            'title' => 'Attribute Group',
            'icon' => 'asterisk',
            'section' => 'shop',
            'roles' => ['su'],
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'orders' => [
            'model' => 'Order',
            'title' => 'Orders',
            'icon' => 'shopping-cart',
            'section' => 'shop',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                    'submodel' => [
                        'discounts' => [],
                        'paymentmethods' => [],
                    ],
                ],
            ],
        ],
        'discounts' => [
            'model' => 'Discount',
            'title' => 'Discount',
            'icon' => 'tags',
            'section' => 'shop',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'paymentmethods' => [
            'model' => 'PaymentMethod',
            'title' => 'Payment Methods',
            'icon' => 'credit-card',
            'section' => 'shop',
            'roles' => ['su'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'users' => [
            'model' => 'User',
            'title' => 'Users',
            'icon' => 'users',
            'section' => 'users',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                ],
            ],
        ],
        'companies' => [
            'model' => 'Company',
            'title' => 'Companies',
            'icon' => 'building',
            'section' => 'users',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                ],
            ],
        ],
        'contacts' => [
            'model' => 'Contact',
            'title' => 'Info Request',
            'icon' => 'envelope',
            'section' => 'communications',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                ],
            ],
        ],
        'newsletters' => [
            'model' => 'Newsletter',
            'title' => 'Newsletter',
            'icon' => 'envelope-open-text',
            'section' => 'communications',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                ],
            ],
        ],
        'examples' => [
            'model' => 'Example',
            'title' => 'Example',
            'icon' => 'graduation-cap',
            'section' => 'example',
            'roles' => ['su', 'admin', 'user'],
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                ],
            ],
        ],
        'media' => [
            'model' => 'Media',
            'title' => 'Media',
            'icon' => 'file',
            'section' => 'media',
            'roles' => ['su', 'admin'],
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
            ],
        ],
        'adminusers' => [
            'model' => 'AdminUser',
            'title' => 'Admin',
            'icon' => 'users',
            'section' => 'admincms',
            'roles' => ['su', 'admin'],
            'menu' => [
                'tool' => [
                    'show' => true,
                    'order' => 1,
                    'action' => ['add'],
                ],
            ],
        ],
        'api_docs' => [
            'title' => 'api_docs.title',
            'icon' => 'book-open',
            'route' => 'admin_api_docs',
            'visible_if' => 'canHoldApiTokens',
            'section' => 'admincms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => true,
                ],
            ],
        ],
    ],
];
