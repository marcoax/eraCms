<?php

return [

    /*
     * Generic values are filled when neither package was able to guess out the value.
     *
     * @var array
     */
    'item_per_pages' => 25,
    /*
     * Dashboard Groups: each section names one in its `section` key. The label heads the
     * group on the dashboard and, for sections with `menu.top-bar.group`, in the sidebar;
     * `startClosed` keeps that sidebar group closed until toggled. `'hidden' => true` drops every
     * section of the group from the dashboard and the sidebar, without disabling or authorizing
     * any; the same flag on a section, after its `section` entry, drops only that section and its
     * submenu. `php artisan eracms:configure-dashboard-groups` (run by `eracms:install`) sets it
     * from the groups and the Projects and Products sections left unchecked.
     */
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
        // Dashboard Group: cms
        'articles' => [
            'model' => 'Article',
            'title' => 'Pages',
            'icon' => 'newspaper',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                    'action' => ['add'],
                    'submodel' => [
                        'hpsliders' => [],
                        'news' => [],
                        'tags' => [],
                        'socials' => [],
                        'metrics' => [],
                        'faqs' => [],
                        'courses' => [],
                        'locations' => [],
                    ],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'export' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 1,
                'preview' => 1,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true, 'order_field' => 'articles.id'],
                'image' => ['type' => 'image', 'field' => 'image'],
                'parent' => ['type' => 'relation', 'relation' => 'parent', 'field' => 'title'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true, 'order_field' => 'article_translations.title', 'class' => 'w-2/12'],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true, 'order_field' => 'article_translations.slug'],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'editable' => true, 'orderable' => true],
                'top_menu' => ['type' => 'boolean', 'field' => 'top_menu', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true, 'order_field' => 'articles.created_at'],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true, 'order_field' => 'articles.updated_at'],
            ],
            'field_searchable' => [
                /*
                 * This is the 'relation' version which builds a dropdown input for the corresponding relation.
                 * It should be only used when there are only a few records to show.
                 * 'has' keeps only the records with at least one related record through the named relation.
                 */
                'parent_id' => [
                    'label' => 'parent',
                    'type' => 'relation',
                    'model' => 'article',
                    'relation' => 'parent',
                    'value' => 'id',
                    'field' => 'title',
                    'has' => 'children',
                    'cssClass' => 'selectize',
                ],
                'is_active' => [
                    'label' => 'is_active',
                    'type' => 'select',
                    'field' => 'is_active',
                    'mode' => 'strict',
                    'cssClass' => '',
                    'select_data' => [
                        0 => 'btn_no',
                        1 => 'btn_yes',
                    ],
                ],
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'slug', 'field' => 'slug'],
                'sort' => ['type' => 'number', 'label' => 'sort', 'field' => 'sort', 'mode' => 'strict'],
            ],
            'list_query_string_parameters' => ['parent_id', 'title', 'is_active', 'orderBy', 'orderType'],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'parent' => ['type' => 'relation', 'relation' => 'parent', 'field' => 'title', 'label' => 'parent'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'Slug', 'field' => 'slug'],
                'sort' => ['type' => 'text', 'label' => 'Sort', 'field' => 'sort'],
            ],

            'joinTable' => 'article_translations',
            'foreignJoinKey' => 'article_id',
            'localJoinKey' => 'id',
            'whereFilter' => 'locale="it" ',
            'withRelation' => ['translations', 'parent.translations'], // array
            'orderBy' => 'sort,article_translations.title',
            'orderType' => 'ASC',

            'editTemplate' => 'admin.article.edit',
            'showMedia' => 1,
            'showBlock' => 1,
            'showMediaCategory' => 1,
            'showMediaImages' => 1,
            'showMediaDoc' => 1,
            'showSeo' => 1,

            'placeholder_content' => ['roles' => ['su', 'admin'], 'fields' => ['subtitle', 'description', 'abstract']],
            'seo_suggestion' => ['fields' => ['title', 'subtitle', 'abstract', 'description']],
            'text_revision' => ['roles' => ['su', 'admin'], 'fields' => ['title', 'subtitle', 'description', 'abstract']],
        ],
        'hpsliders' => [
            'model' => 'HpSlider',
            'title' => 'Home Sliders',
            'icon' => 'image',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create-modal' => 1,
                'copy-modal' => 1,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'is_active' => [
                    'label' => 'status',
                    'type' => 'select',
                    'field' => 'is_active',
                    'mode' => 'strict',
                    'cssClass' => '',
                    'select_data' => [
                        0 => 'not_active',
                        1 => 'active',
                    ],
                ],
            ],
            'list_query_string_parameters' => ['is_active', 'orderBy', 'orderType'],

            'orderBy' => 'sort',
            'orderType' => 'ASC',
        ],
        'news' => [
            'model' => 'News',
            'title' => 'News',
            'icon' => 'bullhorn',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 1,
                'preview' => 1,
                'view' => 0,
                'selectable' => 1,
                'export' => 1,
            ],

            'field' => [
                'image' => ['type' => 'relation_image', 'relation' => 'imageMedia', 'field' => 'file_name'],
                'published_at' => ['type' => 'date', 'field' => 'published_at', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true],
                'tags' => ['type' => 'relation', 'relation' => 'tags', 'field' => 'title', 'multiple' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'published_at', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'published_at', 'class' => 'col-span-6 sm:col-span-1'],
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
                'tags' => [
                    'label' => 'search_by_tags',
                    'type' => 'relation',
                    'model' => 'tag',
                    'relation' => 'tags',
                    'value' => 'id',
                    'field' => 'title',

                    'cssClass' => 'selectize',
                ],

            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'published_at' => ['type' => 'text', 'field' => 'published_at', 'label' => 'published_at'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],
                'description' => ['type' => 'text', 'label' => 'Description', 'field' => 'description'],
                'slug' => ['type' => 'text', 'label' => 'Slug', 'field' => 'slug'],
                'sort' => ['type' => 'text', 'label' => 'Sort', 'field' => 'sort'],
                'created_at' => ['type' => 'datetime', 'label' => 'created_at', 'field' => 'created_at'],
            ],

            'withRelation' => ['tags'], // array
            'orderBy' => 'published_at',
            'orderType' => 'desc',

            'showMedia' => 1,
            'showBlock' => 1,
            'showMediaCategory' => 0,
            'showMediaImages' => 1,
            'showMediaDoc' => 0,
            'showSeo' => 1,

            'placeholder_content' => ['roles' => ['su', 'admin'], 'fields' => ['subtitle', 'description']],
            'seo_suggestion' => ['roles' => ['su', 'admin'], 'fields' => ['title', 'subtitle', 'description']],
            'text_revision' => ['roles' => ['su', 'admin'], 'fields' => ['title', 'subtitle', 'description']],
        ],
        'tags' => [
            'model' => 'Tag',
            'title' => 'TagsNews',
            'icon' => 'tag',
            'section' => 'cms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 0,
                'edit-modal' => 1,
                'delete' => 1,
                'create' => 0,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
        ],
        'socials' => [
            'model' => 'Social',
            'title' => 'Social',
            'icon' => 'share-alt',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'editable', 'field' => 'title', 'orderable' => true],
                'icon' => ['type' => 'editable', 'field' => 'icon', 'orderable' => true],
                'link' => ['type' => 'editable', 'field' => 'link', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'sort',
            'orderType' => 'ASC',
        ],
        'metrics' => [
            'model' => 'Metric',
            'title' => 'Metrics',
            'icon' => 'sort-numeric-up',
            'section' => 'cms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit-modal' => 1,
                'export' => 0,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 0,
                'copy-modal' => 1,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],
            'selectable' => 1,

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'editable', 'field' => 'title', 'orderable' => true, 'class' => 'w-2/12'],
                'value' => ['type' => 'editable', 'field' => 'value', 'orderable' => true, 'class' => 'w-1/12'],
                'unit' => ['type' => 'editable', 'field' => 'unit', 'orderable' => true, 'class' => 'w-1/12'],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'editable' => true, 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
        ],
        'faqs' => [
            'model' => 'Faq',
            'title' => 'Faqs',
            'icon' => 'question',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create-modal' => 1,
                'copy-modal' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'sort',
            'orderType' => 'ASC',

            'modal' => [
                'fullscreen' => false,
            ],
            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 1,
        ],
        'courses' => [
            'model' => 'Course',
            'title' => 'Corsi',
            'icon' => 'graduation-cap',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 0,
                'export' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'category' => ['type' => 'relation', 'relation' => 'category', 'field' => 'title'],
                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'date_start' => ['type' => 'date', 'field' => 'date_start', 'orderable' => true],
                'date_end' => ['type' => 'date', 'field' => 'date_end', 'orderable' => true],
                'location' => ['type' => 'text', 'field' => 'location', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
            ],
            'field_searchable' => [
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'date_start', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'date_start', 'class' => 'col-span-6 sm:col-span-1'],
                'is_active' => [
                    'label' => 'is_active',
                    'type' => 'select',
                    'field' => 'is_active',
                    'mode' => 'strict',
                    'select_data' => [0 => 'btn_no', 1 => 'btn_yes'],
                    'cssClass' => '',
                ],
            ],

            'withRelation' => ['category'],
            'orderBy' => 'date_start',
            'orderType' => 'DESC',

            'showMedia' => 0,
            'showSeo' => 0,
        ],
        'locations' => [
            'model' => 'Location',
            'title' => 'Musei',
            'icon' => 'university',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'export' => 0,
                'delete' => 1,
                'create' => 1,
                'copy' => 1,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true, 'order_field' => 'locations.id'],
                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true, 'order_field' => 'location_translations.title'],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true, 'order_field' => 'location_translations.slug'],
                'lat' => ['type' => 'editable', 'field' => 'lat', 'orderable' => true],
                'lng' => ['type' => 'editable', 'field' => 'lng', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'editable' => true, 'orderable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true, 'order_field' => 'locations.created_at'],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true, 'order_field' => 'locations.updated_at'],
            ],
            'field_searchable' => [
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'parent' => ['type' => 'relation', 'relation' => 'parent', 'field' => 'title', 'label' => 'parent'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'Slug', 'field' => 'slug'],
                'sort' => ['type' => 'text', 'label' => 'Sort', 'field' => 'sort'],
            ],

            'joinTable' => 'location_translations',
            'foreignJoinKey' => 'location_id',
            'localJoinKey' => 'id',
            'whereFilter' => 'locale="it"',
            'withRelation' => ['translations'], // array
            'orderBy' => 'sort,location_translations.title',
            'orderType' => 'ASC',

            'showMedia' => 1,
            'showBlock' => 0,
            'showMediaCategory' => 1,
            'showMediaImages' => 1,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'projects' => [
            'model' => 'Project',
            'title' => 'Project',
            'icon' => 'project-diagram',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'action' => ['add'],
                    'submodel' => [
                        'categories' => [],
                    ],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'edit-modal' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'category' => ['type' => 'relation', 'relation' => 'category', 'field' => 'title'],
                'tags' => ['type' => 'relation', 'relation' => 'tags', 'field' => 'title', 'multiple' => true],

                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'withRelation' => ['tags'], // array
            'orderBy' => 'sort',
            'orderType' => 'ASC',

            'showMedia' => 1,
            'showMediaCategory' => 0,
            'showMediaImages' => 1,
            'showMediaDoc' => 1,
            'showSeo' => 1,

            'placeholder_content' => ['roles' => ['su', 'admin'], 'fields' => ['subtitle', 'abstract', 'description']],
        ],
        'blocks' => [
            'model' => 'Block',
            'title' => 'Pages',
            'icon' => 'newspaper',
            'section' => 'cms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 0,
                'export' => 0,
                'delete' => 1,
                'create' => 0,
                'copy' => 1,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
                'edit-modal' => 0,
                'create-modal' => 0,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'editable' => true, 'orderable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'sort' => ['type' => 'text', 'label' => 'sort', 'field' => 'sort'],
            'field_searchable' => [],

            'showMedia' => 1,
            'showMediaCategory' => 1,
            'showMediaImages' => 1,
            'showMediaDoc' => 1,
            'showSeo' => 0,
        ],
        'widgets' => [
            'model' => 'Widget',
            'title' => 'Widgets',
            'icon' => 'gift',
            'section' => 'cms',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'export' => 0,
                'delete' => ['roles' => ['su']],
                'create' => ['roles' => ['su']],
                'copy' => ['roles' => ['su']],
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'image' => ['type' => 'image', 'field' => 'image'],
                'code' => ['type' => 'text', 'field' => 'code', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'date_start' => ['type' => 'date', 'field' => 'date_start', 'orderable' => true],
                'date_end' => ['type' => 'date', 'field' => 'date_end', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'editable' => true, 'orderable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
            ],
            'field_searchable' => [
                'code' => ['type' => 'text', 'label' => 'code', 'field' => 'code'],
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'date_start', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'date_start', 'class' => 'col-span-6 sm:col-span-1'],
                'is_active' => [
                    'label' => 'is_active',
                    'type' => 'select',
                    'field' => 'is_active',
                    'mode' => 'strict',
                    'select_data' => [0 => 'btn_no', 1 => 'btn_yes'],
                    'cssClass' => '',
                ],
            ],

            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],

        // Dashboard Group: shop
        'products' => [
            'model' => 'Product',
            'title' => 'Product',
            'icon' => 'cube',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => 1,
                    'action' => ['add'],
                    'submodel' => [
                        'categories' => [],
                        'productattributes' => [],
                        'productattributegroups' => [],
                        'productattributegrouptypes' => [],
                    ],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 0,
                'preview' => 1,
                'view' => 0,
                'selectable' => 1,
                'export' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'category' => ['type' => 'relation', 'relation' => 'category', 'field' => 'title'],
                'image' => ['type' => 'image', 'field' => 'image'],
                'code' => ['type' => 'editable', 'field' => 'code', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'price' => ['type' => 'text', 'field' => 'price', 'orderable' => true, 'class' => 'font-mono', 'mobile' => 'meta'],
                'full_price' => ['type' => 'text', 'field' => 'full_price', 'orderable' => true, 'class' => 'font-mono'],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'on_sale' => ['type' => 'boolean', 'field' => 'on_sale', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_exportable' => [
                'code' => ['type' => 'text', 'label' => 'Code', 'field' => 'code'],
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],

            ],

            'orderBy' => 'sort',
            'orderType' => 'ASC',

            'editTemplate' => 'admin.product.edit',
            /* 'relations' => [
                'variants' => [
                    'model' => 'productvariants',
                    'fields' => ['code','label'],
                    'foreign_relation' => 'product'
                ]
            ],*/
            'showMedia' => 1,
            'showMediaCategory' => 0,
            'showMediaImages' => 1,
            'showMediaDoc' => 1,
            'showSeo' => 1,

            'seo_suggestion' => ['fields' => ['title', 'subtitle', 'description']],
        ],
        'categories' => [
            'model' => 'Category',
            'title' => 'Product Categories',
            'icon' => 'folder',
            'section' => 'shop',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create' => 1,
                'copy-modal' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                // 'parent' => ['type' => 'relation', 'relation' => 'parentCategory', 'field' => 'title'],
                'image' => ['type' => 'image', 'field' => 'image'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true],
                'products_count' => ['type' => 'text', 'field' => 'products_count', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'withCount' => ['products'],
            'orderBy' => 'sort',
            'orderType' => 'ASC',

            'modal' => [
                'fullscreen' => false,
            ],
            'showMedia' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 1,
        ],
        'productattributes' => [
            'model' => 'ProductAttribute',
            'title' => 'attribute_values',
            'icon' => 'asterisk',
            'section' => 'shop',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 1,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'string', 'field' => 'id', 'orderable' => true, 'class' => 'id-column'],
                'type' => ['type' => 'relation', 'field' => 'name', 'relation' => 'group'],
                'value' => ['type' => 'text', 'field' => 'name', 'orderable' => true],
                'color' => ['type' => 'color', 'field' => 'color', 'orderable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'name' => ['type' => 'text', 'label' => 'name', 'field' => 'name'],
            ],

            'fall_back_relations' => [
                'group' => [
                    'field' => 'name',
                ],
            ],
            'showMedia' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'productattributegroups' => [
            'model' => 'ProductAttributeGroup',
            'title' => 'Attribute Group',
            'icon' => 'asterisk',
            'section' => 'shop',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'string', 'field' => 'id', 'orderable' => true, 'class' => 'id-column'],
                'type' => ['type' => 'relation', 'field' => 'title', 'relation' => 'type'],
                'name' => ['type' => 'text', 'field' => 'name', 'orderable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'name' => ['type' => 'text', 'label' => 'name', 'field' => 'name'],
            ],

            'orderBy' => 'sort',

            'relations' => [
                'values' => [
                    'model' => 'productattributes',
                    'fields' => ['name'],
                    'foreign_relation' => 'productattributes',
                ],
            ],
            'showMedia' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'productattributegrouptypes' => [
            'model' => 'ProductAttributeGroupType',
            'title' => 'Attribute Group',
            'icon' => 'asterisk',
            'section' => 'shop',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
            ],

            'orderBy' => 'title',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showSeo' => 0,
        ],
        'productvariants' => [
            'model' => 'ProductVariant',
            'title' => 'productvariant',
            'icon' => 'user-edit',
            'section' => 'shop',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit' => 1,
                'delete' => 0,
                'create' => 0,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'string', 'field' => 'id', 'orderable' => true, 'class' => 'id-column'],
                'product' => ['type' => 'relation', 'field' => 'title', 'relation' => 'product'],
                'code' => ['type' => 'text', 'field' => 'code', 'orderable' => true],
                'name' => ['type' => 'text', 'field' => 'label'],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'showMedia' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'orders' => [
            'model' => 'Order',
            'title' => 'Orders',
            'icon' => 'shopping-cart',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'action' => ['add'],
                    'group' => true,
                    'submodel' => [
                        'orderstatuses' => [],
                        'discounts' => [],
                        'paymentmethods' => [],
                        'shipmentmethods' => [],
                        'priceruletypes' => [],
                    ],
                ],
            ],
            'total' => 'total_cost',

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit' => 0,
                'export' => 0,
                'delete' => 0,
                'create' => 0,
                'copy' => 0,
                'preview' => 0,
                'view' => 1,
                'resend-notification' => 1,
                'selectable' => 0,
            ],

            // 'list_custom_header'=>'admin.list.order-big-amount',
            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true, 'mobile' => 'meta'],
                'user' => ['type' => 'text', 'field' => 'user_display', 'mobile' => 'title'],
                'reference' => ['type' => 'text', 'field' => 'reference', 'orderable' => true],
                'coupon' => ['type' => 'text', 'field' => 'discount_code', 'orderable' => true, 'class' => 'text-start'],
                // 'products' => ['type' => 'text', 'field' => 'products_display', 'class' => 'text-start'],
                'products_cost' => ['type' => 'text', 'field' => 'products_cost_display', 'orderable' => true, 'order_field' => 'products_cost', 'class' => 'font-mono'],
                'total_cost' => ['type' => 'text', 'field' => 'total_cost_display', 'orderable' => true, 'order_field' => 'total_cost', 'class' => 'font-mono', 'mobile' => 'meta'],
                'payment' => ['type' => 'text', 'field' => 'payment_method_display'],
                'payment_transaction' => ['type' => 'relation', 'relation' => 'payment', 'field' => 'transaction', 'mobile' => false],
                // 'payment_date' => ['type' => 'relation', 'relation' => 'payment', 'field' => 'created_at'],
                'paid' => ['type' => 'boolean', 'relation' => 'payment', 'model' => 'Payment', 'field' => 'is_paid', 'editable' => true],
                'status' => [
                    'type' => 'relation',
                    'relation' => 'status',
                    'model' => 'OrderStatus',
                    'foreign_key' => 'id',
                    'label_key' => 'title',
                    'label_empty' => 'Seleziona Stato',
                    'order_field' => 'sort',
                    'field' => 'status_id',
                    'editable' => true,
                ],
                'notified_at' => ['type' => 'text', 'field' => 'notified_at_display', 'orderable' => true, 'order_field' => 'notified_at'],
            ],
            'field_searchable' => [
                /*
                * This is the 'relation' version which builds a dropdown input for the corresponding relation.
                * It should be only used when there are only a few records to show.
                */
                'status_id' => [
                    'label' => 'status',
                    'type' => 'relation',
                    'model' => 'OrderStatus',
                    'relation' => 'status',
                    'value' => 'id',
                    'field' => 'title',
                    'cssClass' => 'selectize',
                ],

                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'created_at', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'created_at', 'class' => 'col-span-6 sm:col-span-1'],
                'reference' => ['type' => 'text', 'label' => 'reference', 'field' => 'reference'],
                /*
                 * 'null_check' filters rows where the column is filled or empty. The optional 'options'
                 * map 'filled' / 'empty' to admin.label.* keys; without it they read "Filled" / "Empty".
                 */
                'notified_at' => [
                    'type' => 'null_check',
                    'label' => 'notification_email',
                    'options' => ['filled' => 'notification_sent', 'empty' => 'notification_not_sent'],
                ],

            ],

            'withRelation' => ['payment'], // array
            'orderBy' => 'created_at',
            'orderType' => 'DESC',

            'viewTemplate' => 'eracms_store::admin.views.order',
            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'orderstatuses' => [
            'model' => 'OrderStatus',
            'title' => 'Order Status',
            'icon' => 'credit-card',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit' => 0,
                'edit-modal' => 1,
                'export' => 0,
                'delete' => 0,
                'create' => 0,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],

                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
            ],

            'withRelation' => [], // array
            'orderBy' => 'id',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'discounts' => [
            'model' => 'Discount',
            'title' => 'Discount',
            'icon' => 'tags',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit' => 0,
                'edit-modal' => 1,
                'export' => 0,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'code' => ['type' => 'text', 'field' => 'code', 'orderable' => true],
                'amount' => ['type' => 'text', 'field' => 'label', 'orderable' => true, 'order_field' => 'amount'],
                'date_start' => ['type' => 'date', 'field' => 'date_start', 'orderable' => true],
                'date_end' => ['type' => 'date', 'field' => 'date_end', 'orderable' => true],
                'uses' => ['type' => 'text', 'field' => 'uses', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
            ],

            'orderBy' => 'created_at',
            'orderType' => 'DESC',

            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'paymentmethods' => [
            'model' => 'PaymentMethod',
            'title' => 'Payment Methods',
            'icon' => 'credit-card',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit-modal' => 1,
                'export' => 0,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'fee' => ['type' => 'text', 'field' => 'fee', 'orderable' => true, 'class' => 'font-mono'],
                'code' => ['type' => 'text', 'field' => 'code', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
            ],

            'withRelation' => [], // array
            'orderBy' => 'id',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'shipmentmethods' => [
            'model' => 'ShipmentMethod',
            'title' => 'Shipping Methods',
            'icon' => 'truck',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit-modal' => 1,
                'export' => 0,
                'delete' => 0,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'fee' => ['type' => 'text', 'field' => 'fee', 'orderable' => true, 'class' => 'font-mono'],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'free_shipping_from' => ['type' => 'text', 'field' => 'free_shipping_from', 'orderable' => true, 'class' => 'font-mono'],
                'has_notes' => ['type' => 'boolean', 'field' => 'has_notes', 'orderable' => true, 'editable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
            ],

            'withRelation' => [], // array
            'orderBy' => 'id',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],
        'priceruletypes' => [
            'model' => 'PriceRuleType',
            'title' => 'PriceRuleType',
            'icon' => 'percent',
            'section' => 'shop',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit-modal' => 1,
                'export' => 0,
                'delete' => 0,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'code' => ['type' => 'text', 'field' => 'code', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
            ],

            'orderBy' => 'created_at',
            'orderType' => 'DESC',

            'showMedia' => 0,
            'showMediaCategory' => 0,
            'showMediaImages' => 0,
            'showMediaDoc' => 0,
            'showSeo' => 0,
        ],

        // Dashboard Group: users
        'users' => [
            'model' => 'User',
            'title' => 'Users',
            'icon' => 'users',
            'section' => 'users',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'impersonate' => ['roles' => ['su']],
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'email' => ['type' => 'editable', 'field' => 'email', 'orderable' => true],
                'first_name' => ['type' => 'editable', 'field' => 'firstname', 'orderable' => true],
                'last_name' => ['type' => 'editable', 'field' => 'lastname', 'orderable' => true],
                'company_code' => ['type' => 'editable', 'field' => 'company_code', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'email' => ['type' => 'text', 'label' => 'email', 'field' => 'email'],
                'firstname' => ['type' => 'text', 'label' => 'first_name', 'field' => 'firstname'],
                'lastname' => ['type' => 'text', 'label' => 'last_name', 'field' => 'lastname'],
            ],

            'orderBy' => 'firstname',
            'orderType' => 'ASC',

            'password' => 1,
        ],
        'companies' => [
            'model' => 'Company',
            'title' => 'Companies',
            'icon' => 'building',
            'section' => 'users',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit-modal' => 1,
                'edit' => 0,
                'delete' => 1,
                'create-modal' => 1,

                'create' => 0,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'logo' => ['type' => 'image', 'field' => 'logo'],
                'title' => ['type' => 'editable', 'field' => 'title', 'orderable' => true],
                'code' => ['type' => 'editable', 'field' => 'code', 'orderable' => true],
                'country' => ['type' => 'relation', 'relation' => 'country', 'field' => 'name'],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'code' => ['type' => 'text', 'label' => 'code', 'field' => 'code'],
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
            ],

            'withRelation' => ['country'],
            'orderBy' => 'title',
            'orderType' => 'ASC',
        ],
        // Dashboard Group: communications
        'contacts' => [
            'model' => 'Contact',
            'title' => 'Info Request',
            'icon' => 'envelope',
            'section' => 'communications',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
            'actions' => [
                'edit' => 0,
                'delete' => 0,
                'create' => 0,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'email' => ['type' => 'text', 'field' => 'email', 'orderable' => true],
                'name' => ['type' => 'text', 'field' => 'name', 'orderable' => true],
                'surname' => ['type' => 'text', 'field' => 'surname', 'orderable' => true],
                'company' => ['type' => 'text', 'field' => 'company', 'orderable' => true],
                'message' => ['type' => 'text', 'field' => 'message'],
                'product' => ['type' => 'relation', 'relation' => 'product', 'field' => 'title'],
                'status' => ['type' => 'boolean', 'field' => 'status', 'orderable' => true, 'editable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'id',
            'orderType' => 'DESC',

            'password' => 0,
        ],
        'newsletters' => [
            'model' => 'Newsletter',
            'title' => 'Newsletter',
            'icon' => 'envelope-open-text',
            'section' => 'communications',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'group' => true,
                ],
            ],

            'roles' => ['su', 'admin'],
            'actions' => [
                'edit' => 0,
                'delete' => 1,
                'create' => 0,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'locale' => ['type' => 'locale', 'field' => 'locale', 'orderable' => true],
                'email' => ['type' => 'text', 'field' => 'email', 'orderable' => true],
                'coupon' => ['type' => 'text', 'field' => 'coupon_code', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'title' => ['type' => 'text', 'label' => 'Email', 'field' => 'email'],
                'coupon' => ['type' => 'text', 'field' => 'coupon_code', 'label' => 'Coupon code'],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'label' => 'Created At'],
            ],

            'orderBy' => 'created_at',
            'orderType' => 'DESC',

            'showMedia' => 0,
            'showSeo' => 0,
        ],

        // Dashboard Group: example
        'examples' => [
            'model' => 'Example',
            'title' => 'Example',
            'icon' => 'graduation-cap',
            'section' => 'example',
            'menu' => [
                'home' => true,
                'top-bar' => [
                    'show' => true,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'api' => false,
            'actions' => [
                'edit' => 1,
                'export' => 1,
                'delete' => ['roles' => ['su', 'admin']],
                'create' => 1,
                'copy' => 1,
                'preview' => 0,
                'view' => 1,
                'selectable' => ['roles' => ['su', 'admin']],
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true, 'order_field' => 'examples.id'],
                'date' => ['type' => 'text', 'field' => 'date', 'orderable' => true],
                'article' => ['type' => 'relation', 'relation' => 'article', 'field' => 'title'],
                'article_2' => [
                    'type' => 'relation',
                    'relation' => 'article_2',
                    'field' => 'title',
                    'roles' => ['su', 'admin'],
                ],
                'image' => ['type' => 'image', 'field' => 'image'],
                // 'image_media_id' => ['type' => 'relation_image', 'relation' => 'imageMedia', 'field' => 'file_name'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true, 'order_field' => 'article_translations.title'],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => false],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'readonly' => ['type' => 'readonly', 'field' => 'title', 'orderable' => true],
                'custom' => ['type' => 'custom', 'field' => 'title', 'orderable' => true, 'class' => 'w-3/12'],
                'color' => ['type' => 'color', 'field' => 'color', 'orderable' => true],

                /* 'status_id' => [
                    'type' => 'relation',
                    'relation' => 'statusType',
                    'model' => 'Domain',
                    'filter' => ['domain' => 'imagetype'],
                    'scopes' => ['published'],
                    'foreign_key' => 'id',
                    'label_key' => 'title',
                    'label_empty' => 'Seleziona Stato',
                    'order_field' => 'sort',
                    'field' => 'status_id',
                    'editable' => true,
                ],*/
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true, 'order_field' => 'examples.created_at'],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true, 'order_field' => 'examples.updated_at'],
            ],
            'field_searchable' => [
                'article_id' => [
                    'label' => 'article',
                    'type' => 'relation',
                    'model' => 'article',
                    'relation' => 'article',
                    'value' => 'id',
                    'field' => 'title',
                    'cssClass' => 'selectize',
                ],
                /*
                 * This is the 'suggest' version which builds a dropdown handled by select 2 for the corresponding relation.
                 * It should be used when there are a lot of records to filter.
                 */
                'article_2_id' => [
                    'label' => 'article_2',
                    'type' => 'suggest',
                    'model' => 'article',
                    'value' => 'id',
                    'caption' => 'title',
                    'roles' => ['su', 'admin'],
                ],
                // 'date'   => ['type' => 'date', 'label' => 'date_format', 'field' => 'date'],
                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'date', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'date', 'class' => 'col-span-6 sm:col-span-1'],
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'slug', 'field' => 'slug'],
                'sort' => ['type' => 'number', 'label' => 'sort', 'field' => 'sort', 'mode' => 'strict'],
            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'parent' => ['type' => 'relation', 'relation' => 'parent', 'field' => 'title', 'label' => 'parent'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'Slug', 'field' => 'slug'],
                'sort' => ['type' => 'text', 'label' => 'Sort', 'field' => 'sort'],
            ],

            'joinTable' => 'article_translations',
            'foreignJoinKey' => 'article_id',
            'localJoinKey' => 'id',
            'joinFields' => ['article_translations.id as trans_id'],
            'whereFilter' => 'article_translations.locale="en" ',
            'withRelation' => ['media'],
            'orderBy' => 'article_translations.title,sort',
            'orderType' => 'ASC',

            'viewTemplate' => 'admin.views.example',
            'tabs' => ['check_boxes' => ['title' => 'check_boxes_types', 'icon' => 'check-square', 'context' => 'check_boxes'],
            ],
            'showMedia' => 1,
            'showMediaCropper' => 1,
            'mediaCropper' => [
                'width' => 400,
                'height' => 400,
                'ratio' => 1,
                'fill' => 'transparent',
                'format' => 'jpeg',
                'extension' => 'jpg',
            ],
            'showMediaCategory' => 0,
            'showMediaImages' => 1,
            'showMediaDoc' => 0,
            'showSeo' => 1,
        ],
        'custom_resources' => [
            'model' => 'Example',
            'title' => 'Custom Items',
            'icon' => 'graduation-cap',
            'section' => 'example',
            'extra_url' => 'custom_resources',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,

                ],
            ],

            'roles' => ['su'],
            'api' => false,
            'actions' => [
                'edit' => 0,
                'selectable' => ['roles' => ['su', 'admin']],
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true, 'order_field' => 'examples.id'],
                'date' => ['type' => 'text', 'field' => 'date', 'orderable' => true],
                'article' => ['type' => 'relation', 'relation' => 'article', 'field' => 'title'],
                'article_2' => [
                    'type' => 'relation',
                    'relation' => 'article_2',
                    'field' => 'title',
                    'roles' => ['su', 'admin'],
                ],
                'image' => ['type' => 'image', 'field' => 'image'],
                // 'image_media_id' => ['type' => 'relation_image', 'relation' => 'imageMedia', 'field' => 'file_name'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true, 'order_field' => 'article_translations.title'],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => false],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],

                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true, 'order_field' => 'examples.created_at'],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true, 'order_field' => 'examples.updated_at'],
            ],
            'field_searchable' => [
                /*
                * This is the 'relation' version which builds a dropdown input for the corresponding relation.
                * It should be only used when there are only a few records to show.
                */
                'article_id' => [
                    'label' => 'article',
                    'type' => 'relation',
                    'model' => 'article',
                    'relation' => 'article',
                    'value' => 'id',
                    'field' => 'title',
                    'cssClass' => 'selectize',
                ],
                /*
                 * This is the 'suggest' version which builds a dropdown handled by select 2 for the corresponding relation.
                 * It should be used when there are a lot of records to filter.
                 */
                'article_2_id' => [
                    'label' => 'article_2',
                    'type' => 'suggest',
                    'model' => 'article',
                    'value' => 'id',
                    'caption' => 'title',
                    'roles' => ['su', 'admin'],
                ],
                // 'date'   => ['type' => 'date', 'label' => 'date_format', 'field' => 'date'],
                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'date', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'date', 'class' => 'col-span-6 sm:col-span-1'],
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'slug', 'field' => 'slug'],
                'sort' => ['type' => 'number', 'label' => 'sort', 'field' => 'sort', 'mode' => 'strict'],
            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'parent' => ['type' => 'relation', 'relation' => 'parent', 'field' => 'title', 'label' => 'parent'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],
                'slug' => ['type' => 'text', 'label' => 'Slug', 'field' => 'slug'],
                'sort' => ['type' => 'text', 'label' => 'Sort', 'field' => 'sort'],
            ],

            'joinTable' => 'article_translations',
            'foreignJoinKey' => 'article_id',
            'localJoinKey' => 'id',
            'joinFields' => ['article_translations.id as trans_id'],
            'whereFilter' => 'article_translations.locale="en" ',
            'withRelation' => ['media'],
            'orderBy' => 'article_translations.title,sort',
            'orderType' => 'ASC',

            'viewTemplate' => 'admin.views.example',
            'showMedia' => 1,
            'showMediaCropper' => 1,
            'mediaCropper' => [
                'width' => 400,
                'height' => 400,
                'ratio' => 1,
                'fill' => 'transparent',
                'format' => 'jpeg',
                'extension' => 'jpg',
            ],
        ],

        // Dashboard Group: media
        'media' => [
            'model' => 'Media',
            'title' => 'Media',
            'icon' => 'file',
            'section' => 'media',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'select_roles' => ['su', 'admin', 'user'],
            'api' => false,
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 0,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'image' => ['type' => 'image', 'field' => 'file_name'],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'sort',
            'orderType' => 'ASC',
        ],

        // Dashboard Group: admincms
        'adminusers' => [
            'model' => 'AdminUser',
            'title' => 'Admin',
            'icon' => 'users',
            'section' => 'admincms',
            'menu' => [
                'tool' => [
                    'show' => true,
                    'order' => 1,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su', 'admin'],
            'api' => false,
            'actions' => [
                'edit' => 0,
                'edit-modal' => 1,
                'delete' => ['roles' => ['su', 'admin']],
                'create-modal' => ['roles' => ['su', 'admin']],
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => ['roles' => ['su', 'admin']],
                'impersonate' => ['roles' => ['su']],
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'roles' => ['type' => 'relation', 'relation' => 'roles', 'field' => 'name', 'multiple' => true],
                'email' => ['type' => 'editable', 'field' => 'email', 'orderable' => true],
                'first_name' => ['type' => 'editable', 'field' => 'first_name', 'orderable' => true],
                'last_name' => ['type' => 'editable', 'field' => 'last_name', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'first_name',
            'orderType' => 'ASC',

            'tabs' => ['api_tokens' => ['title' => 'api_tokens', 'icon' => 'key', 'context' => 'api_tokens']],
            'password' => 1,
        ],
        'settings' => [
            'model' => 'Setting',
            'title' => 'Setting',
            'icon' => 'wrench',
            'section' => 'admincms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
                'tool' => [
                    'show' => true,
                    'order' => 2,
                ],
            ],

            'roles' => ['su', 'admin'],
            'api' => false,
            'actions' => [
                'edit-modal' => 1,
                'edit' => 0,
                'delete' => 1,
                'create-modal' => 1,
                'copy-modal' => 1,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'domain' => ['type' => 'editable', 'field' => 'domain', 'orderable' => true],
                'key' => ['type' => 'text', 'field' => 'key', 'orderable' => true],
                'value' => ['type' => 'editable', 'field' => 'value', 'orderable' => true],
                'description' => ['type' => 'editable', 'field' => 'description', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'domain' => [
                    'label' => 'domain',
                    'type' => 'select',
                    'field' => 'domain',
                    'options_from' => 'distinct',
                    'mode' => 'strict',
                ],
            ],

            'orderBy' => 'key',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showSeo' => 0,
        ],
        'domains' => [
            'model' => 'Domain',
            'title' => 'Domain',
            'icon' => 'folder',
            'section' => 'admincms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
                'tool' => [
                    'show' => true,
                    'order' => 3,
                ],
            ],

            'roles' => ['su'],
            'api' => false,
            'actions' => [
                'edit' => 0,
                'edit-modal' => 1,
                'create-modal' => 1,
                'copy-modal' => 1,
                'delete' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'domain' => ['type' => 'text', 'field' => 'domain', 'orderable' => true],
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'value' => ['type' => 'editable', 'field' => 'value'],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'sort' => ['type' => 'editable', 'field' => 'sort', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'domain',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showSeo' => 0,
        ],
        /************************  LOCALIZATION **********************/
        'countries' => [
            'model' => 'Country',
            'title' => 'Country',
            'icon' => 'folder',
            'section' => 'admincms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
                'tool' => [
                    'show' => true,
                    'order' => 4,
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit-modal' => 1,
                'delete' => 0,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'name' => ['type' => 'editable', 'field' => 'name', 'orderable' => true],
                // 'id_continent' => ['type' => 'text', 'label' => 'id_continent', 'field' => 'id_continent'],
                'iso_code' => ['type' => 'editable', 'field' => 'iso_code', 'orderable' => true],
                'vat' => ['type' => 'editable', 'field' => 'vat', 'orderable' => true],
                'eu' => ['type' => 'boolean', 'field' => 'eu', 'orderable' => true, 'editable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'name' => ['type' => 'text', 'label' => 'name', 'field' => 'name'],
                'iso_code' => ['type' => 'text', 'label' => 'code', 'field' => 'iso_code'],
            ],

            'orderBy' => 'name',
            'orderType' => 'ASC',

            'showMedia' => 0,
            'showSeo' => 0,
        ],
        'provinces' => [
            'model' => 'Province',
            'title' => 'Province',
            'icon' => 'flag',
            'section' => 'admincms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'export' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'state' => ['type' => 'relation', 'field' => 'title', 'relation' => 'state'],
                'code' => ['type' => 'editable', 'field' => 'code', 'orderable' => true],
                'title' => ['type' => 'editable', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
            'field_searchable' => [
                'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'title' => ['type' => 'text', 'label' => 'Title', 'field' => 'title'],
                'code' => ['type' => 'text', 'label' => 'Code', 'field' => 'code'],

            ],

            'orderBy' => 'title',
            'orderType' => 'ASC',
        ],
        'states' => [
            'model' => 'State',
            'title' => 'State',
            'icon' => 'flag',
            'section' => 'admincms',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                    'action' => ['add'],
                ],
            ],

            'roles' => ['su'],
            'actions' => [
                'edit' => 1,
                'delete' => 1,
                'create' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'country' => ['type' => 'relation', 'field' => 'name', 'relation' => 'country'],
                'title' => ['type' => 'editable', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active', 'orderable' => true, 'editable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],

            'orderBy' => 'title',
            'orderType' => 'ASC',
        ],
        'roles' => [
            'model' => 'Role',
            'title' => 'Roles',
            'icon' => 'graduation-cap',
            'section' => 'admincms',
            'menu' => [
                'tool' => [
                    'show' => true,
                    'order' => 5,
                ],
            ],

            'roles' => ['su'],
            'api' => false,
            'actions' => [
                'edit-modal' => 1,
                'delete' => 1,
                'create-modal' => 1,
                'copy' => 0,
                'preview' => 0,
                'view' => 0,
                'selectable' => 1,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'name' => ['type' => 'editable', 'field' => 'name', 'orderable' => true],
                'display_name' => ['type' => 'editable', 'field' => 'display_name', 'orderable' => true],
                'description' => ['type' => 'text', 'field' => 'description', 'orderable' => true],
                'level' => ['type' => 'editable', 'field' => 'level', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'orderable' => true],
                'updated_at' => ['type' => 'date', 'field' => 'updated_at', 'orderable' => true],
            ],
        ],
        /*
         * Read-only log of the AI Generations, one row per call AiGenerator sends (ADR-0005).
         * `select_data` of `feature` lists the AiFeature cases; `output` is shown in the detail only.
         */
        'ai_generations' => [
            'model' => 'AiGeneration',
            'title' => 'AI Generations',
            'icon' => 'robot',
            'section' => 'admincms',
            'extra_url' => 'ai_generations',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
                'tool' => [
                    'show' => true,
                    'order' => 6,
                ],
            ],

            'roles' => ['su'],
            'read_only' => true,
            'actions' => [
                'edit' => 0,
                'create' => 0,
                'delete' => 0,
                'copy' => 0,
                'export' => 1,
                'preview' => 0,
                'view' => 1,
                'selectable' => 0,
            ],

            'field' => [
                'id' => ['type' => 'text', 'field' => 'id', 'orderable' => true],
                'created_at' => ['type' => 'date', 'field' => 'created_at', 'format' => 'd-m-Y H:i', 'orderable' => true, 'mobile' => 'meta'],
                'user' => ['type' => 'relation', 'relation' => 'user', 'field' => 'full_name', 'mobile' => 'meta'],
                'feature' => ['type' => 'text', 'field' => 'feature_display', 'orderable' => true, 'order_field' => 'feature', 'mobile' => 'title'],
                'section' => ['type' => 'text', 'field' => 'section', 'orderable' => true],
                'locales' => ['type' => 'text', 'field' => 'locales_display'],
                'model' => ['type' => 'text', 'field' => 'model', 'orderable' => true],
                'input_tokens' => ['type' => 'integer', 'field' => 'input_tokens', 'orderable' => true, 'class' => 'font-mono', 'mobile' => 'control'],
                'output_tokens' => ['type' => 'integer', 'field' => 'output_tokens', 'orderable' => true, 'class' => 'font-mono', 'mobile' => 'control'],
                'status' => ['type' => 'text', 'field' => 'status_display', 'orderable' => true, 'order_field' => 'status', 'mobile' => 'control'],
                'duration_ms' => ['type' => 'integer', 'field' => 'duration_ms', 'orderable' => true, 'class' => 'font-mono'],
            ],
            'field_searchable' => [
                'feature' => [
                    'label' => 'feature',
                    'type' => 'select',
                    'field' => 'feature',
                    'mode' => 'strict',
                    'cssClass' => '',
                    'select_data' => [
                        'seo_suggestion' => 'ai_feature_seo_suggestion',
                        'placeholder_content' => 'ai_feature_placeholder_content',
                        'text_revision' => 'ai_feature_text_revision',
                        'playground' => 'ai_feature_playground',
                    ],
                ],
                'user_id' => [
                    'label' => 'user',
                    'type' => 'relation',
                    'model' => 'AdminUser',
                    'relation' => 'user',
                    'value' => 'id',
                    'field' => 'email',
                    'cssClass' => 'selectize',
                ],
                'status' => [
                    'label' => 'status',
                    'type' => 'select',
                    'field' => 'status',
                    'mode' => 'strict',
                    'cssClass' => '',
                    'select_data' => [
                        'success' => 'ai_generation_success',
                        'failed' => 'ai_generation_failed',
                    ],
                ],
                'from_date' => ['type' => 'date_range', 'label' => 'data_from', 'field' => 'created_at', 'class' => 'col-span-6 sm:col-span-1'],
                'to_date' => ['type' => 'date_range', 'label' => 'data_to', 'field' => 'created_at', 'class' => 'col-span-6 sm:col-span-1'],
            ],
            'field_exportable' => [
                'id' => ['type' => 'integer', 'field' => 'id', 'label' => 'id'],
                'created_at' => ['type' => 'text', 'field' => 'created_at', 'label' => 'Date'],
                'user' => ['type' => 'relation', 'relation' => 'user', 'field' => 'email', 'label' => 'User'],
                'feature' => ['type' => 'text', 'field' => 'feature_display', 'label' => 'Feature'],
                'section' => ['type' => 'text', 'field' => 'section', 'label' => 'Section'],
                'locales' => ['type' => 'text', 'field' => 'locales_display', 'label' => 'Locales'],
                'driver' => ['type' => 'text', 'field' => 'driver', 'label' => 'Driver'],
                'model' => ['type' => 'text', 'field' => 'model', 'label' => 'Model'],
                'input_tokens' => ['type' => 'integer', 'field' => 'input_tokens', 'label' => 'Input tokens'],
                'output_tokens' => ['type' => 'integer', 'field' => 'output_tokens', 'label' => 'Output tokens'],
                'status' => ['type' => 'text', 'field' => 'status_display', 'label' => 'Status'],
                'error_kind' => ['type' => 'text', 'field' => 'error_kind', 'label' => 'Error kind'],
                'duration_ms' => ['type' => 'integer', 'field' => 'duration_ms', 'label' => 'Duration (ms)'],
            ],

            'orderBy' => 'created_at',
            'orderType' => 'DESC',

            'viewTemplate' => 'admin.views.ai_generation',
            'showMedia' => 0,
            'showSeo' => 0,
        ],
        'api_docs' => [
            'title' => 'api_docs.title',
            'icon' => 'book-open',
            'section' => 'admincms',
            'route' => 'admin_api_docs',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => true,
                ],
            ],

            'visible_if' => 'canHoldApiTokens',
            'api' => false,
        ],
        'custom_url' => [
            'title' => 'example.com',
            'icon' => 'share-alt',
            'section' => 'admincms',
            'extra_url' => 'https://example.com',
            'target_url' => '_new',
            'menu' => [
                'home' => false,
                'top-bar' => [
                    'show' => false,
                ],
            ],

            'roles' => ['su', 'admin', 'user'],
        ],
    ],
];
