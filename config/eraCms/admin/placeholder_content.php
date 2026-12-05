<?php

/*
|--------------------------------------------------------------------------
| Placeholder Content
|--------------------------------------------------------------------------
|
| Filler text for a site under construction: a button in the full create
| and edit forms fills the empty `required` text fields (and the optional ones the section lists) of every active locale,
| without saving, and a dialog in the list creates unpublished items.
|
| The texts come from one file per locale in `resources/placeholder-content`, written by
| `php artisan eracms:placeholder-content-pool`; an installer may replace them.
|
| Data sharing: with the `ai` driver the form button sends the section's content type, the site
| name, the names and limits of the fields to fill, the text the operator already wrote in the
| section's other text fields and the site's activity (the `## Activity` section of the SEO
| guidelines) to the configured provider and to the model's vendor, as the SEO Suggestion does.
| Check the data-processing terms of both before switching the driver for a client.
|
*/
return [
    // The Setting that switches the feature on (value 1), read with Features::hasFeature().
    // Missing or 0 means off, whatever the sections below say.
    'setting' => 'admin:placeholder_content',

    // Which sections offer it, to which roles and with which optional fields is
    // declared per section in `list.php`, under `placeholder_content`.

    // How many items the list dialog may create at once.
    'quantities' => [5, 10, 15],

    // Words of a long text field (textarea, wysiwyg) for each size.
    'sizes' => [
        'small' => 25,
        'medium' => 80,
        'large' => 200,
    ],
    'default_size' => 'medium',

    // Long text fields that are always small, whatever size is chosen.
    'small_fields' => ['abstract'],

    // Characters of a short text field; a shorter `max` validation rule of the field wins.
    'short_max_length' => 80,

    // Every generated text starts with it, so the SEO Suggestion refuses the locale:
    // keep one of `seo_suggestion.placeholder_markers` in it.
    'marker' => 'Lorem ipsum',

    // Who writes the texts of the form button: `local`, the pool above (no network, no key), or `ai`,
    // the provider below through the Laravel AI SDK, one call for every active locale. Any other value
    // means `local`. With `ai` the button is hidden while the provider has no API key: there is no
    // silent fallback to the pool. The list dialog always uses the pool.
    'driver' => env('ERACMS_PLACEHOLDER_CONTENT_DRIVER', 'local'),

    // A provider of config/ai.php; `ai.default` is not used. A null model is the provider's `models.text.default`.
    // The model must support structured output.
    'provider' => env('ERACMS_PLACEHOLDER_CONTENT_PROVIDER', 'opencode'),
    'model' => env('ERACMS_PLACEHOLDER_CONTENT_MODEL'),

    // Characters of each field the operator already filled that are sent, without markup, as the
    // subject of the empty ones. 0 sends none.
    'context_max_chars' => (int) env('ERACMS_PLACEHOLDER_CONTENT_CONTEXT_MAX_CHARS', 500),

    // Seconds the provider may take to answer before the request fails.
    'timeout' => (int) env('ERACMS_PLACEHOLDER_CONTENT_TIMEOUT', 60),

    // AI generations per minute and per day each admin user may request from the form button,
    // counted apart from the SEO Suggestion ones. The `local` driver is not limited.
    'rate_limit' => (int) env('ERACMS_PLACEHOLDER_CONTENT_RATE_LIMIT', 5),
    'daily_limit' => (int) env('ERACMS_PLACEHOLDER_CONTENT_DAILY_LIMIT', 100),
];
