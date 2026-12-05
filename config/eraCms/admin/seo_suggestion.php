<?php

/*
|--------------------------------------------------------------------------
| SEO Suggestions
|--------------------------------------------------------------------------
|
| The panel in the SEO section of the full create and edit forms that offers
| three SEO Suggestions for the selected locale, drawn by an AI provider.
|
| Data sharing: with the `ai` driver the page content of the selected locale, including
| unsaved and unpublished text, is sent to the configured provider and to the model's
| vendor. Check the data-processing terms of both before switching the Setting on for a client.
|
*/
return [
    // The Setting that switches the feature on (value 1), read with Features::hasFeature().
    // Missing or 0 means off: a client opts in from the admin, once the provider's terms are accepted.
    'setting' => 'admin:seo_suggestion',

    // Which Admin Sections offer SEO Suggestions, to which roles and from which fields is declared
    // in the section's `seo_suggestion` entry in list.php (any section whose model uses HasSeoFields).

    // Tone identifiers are stored in seo.md; labels belong to the admin translations.
    'tones' => [
        'professional' => 'admin.seo_suggestion.tones.professional',
        'friendly' => 'admin.seo_suggestion.tones.friendly',
        'persuasive' => 'admin.seo_suggestion.tones.persuasive',
        'technical' => 'admin.seo_suggestion.tones.technical',
    ],
    'default_tone' => 'professional',
    // The admin user's language selects a sibling seo.<locale>.md when present; otherwise use this file.
    'guidelines_path' => __DIR__.'/seo.md',
    'guidelines_max_bytes' => 20000,

    // Placeholder Content: a source holding any of these (case-insensitive, HTML removed) gets no suggestion.
    'placeholder_markers' => ['lorem', 'testo da inserire'],

    // Who draws the suggestions: `simulated` (alias `fake`), the simulated provider (no network, no key),
    // or `ai`, the provider below through the Laravel AI SDK. Any other value means `ai`.
    // With `ai` the panel is hidden while the provider has no API key.
    'driver' => env('ERACMS_SEO_SUGGESTION_DRIVER', 'ai'),

    // A provider of config/ai.php; `ai.default` is not used. A null model is the provider's `models.text.default`.
    // The model must support structured output.
    'provider' => env('ERACMS_SEO_SUGGESTION_PROVIDER', 'opencode'),
    'model' => env('ERACMS_SEO_SUGGESTION_MODEL'),

    // Seconds the provider may take to answer before the request fails. On a 429 or 5xx with a short
    // Retry-After the SDK retries once, so one generation can take up to about twice this.
    'timeout' => (int) env('ERACMS_SEO_SUGGESTION_TIMEOUT', 30),

    // Generations per minute and per day each admin user may request. A site-wide cap belongs on
    // the provider account, as a spend limit.
    'rate_limit' => (int) env('ERACMS_SEO_SUGGESTION_RATE_LIMIT', 10),
    'daily_limit' => (int) env('ERACMS_SEO_SUGGESTION_DAILY_LIMIT', 200),

    // Characters of page content sent per generation, HTML removed: the sources are cut, in the
    // order of the section's fields, once this budget is spent.
    'source_max_chars' => (int) env('ERACMS_SEO_SUGGESTION_SOURCE_MAX_CHARS', 6000),

    // The simulated provider answers `ok` (three options), `insufficient` (a reason, no options) or `error`.
    'simulated' => [
        'mode' => env('ERACMS_SEO_SUGGESTION_SIMULATED_MODE', 'ok'),
    ],
];
