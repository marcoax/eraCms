<?php

/*
|--------------------------------------------------------------------------
| Text Revision
|--------------------------------------------------------------------------
|
| The revision of a text the operator already wrote: next to a filled text field
| (input, textarea or wysiwyg) of the full form, a dialog proposes the same text with its
| grammar corrected or rewritten for clarity, in the language of the field. The operator accepts
| or discards the proposal; nothing is saved. A wysiwyg keeps its markup: the proposal may use
| only the tags and attributes of the original and must keep its link and image addresses.
|
| Data sharing: the text of the field, as the operator typed it (unsaved and unpublished text
| included), goes to the configured provider and to the model's vendor. Check the data-processing
| terms of both before switching the Setting on for a client.
|
*/
return [
    // The Setting that switches the feature on (value 1), read with Features::hasFeature().
    // Missing or 0 means off, whatever the sections say.
    'setting' => 'admin:text_revision',

    // Which sections offer it, to which roles and on which fields is declared per section in
    // `list.php`, under `text_revision`.

    // A provider of config/ai.php; `ai.default` is not used. A null model is the provider's `models.text.default`.
    // The model must support structured output. Without the provider's API key the command is hidden.
    'provider' => env('ERACMS_TEXT_REVISION_PROVIDER', 'opencode'),
    'model' => env('ERACMS_TEXT_REVISION_MODEL'),

    // Seconds the provider may take to answer before the request fails.
    'timeout' => (int) env('ERACMS_TEXT_REVISION_TIMEOUT', 60),

    // Characters of a field that declares no `max` validation rule: the longest text sent and
    // the longest proposal accepted. An input takes `input_max_length`, the width of its string
    // column, since a longer value would be cut on save; a textarea or a wysiwyg takes `max_length`,
    // a wysiwyg counting its text only, markup excluded.
    'input_max_length' => (int) env('ERACMS_TEXT_REVISION_INPUT_MAX_LENGTH', 255),
    'max_length' => (int) env('ERACMS_TEXT_REVISION_MAX_LENGTH', 2000),

    // Revisions per minute and per day each admin user may request, counted apart from the
    // SEO Suggestion and Placeholder Content ones.
    'rate_limit' => (int) env('ERACMS_TEXT_REVISION_RATE_LIMIT', 10),
    'daily_limit' => (int) env('ERACMS_TEXT_REVISION_DAILY_LIMIT', 200),
];
