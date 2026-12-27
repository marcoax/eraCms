# Customising AI-generated Placeholder Content

How an installer shapes what the `ai` driver of the Placeholder Content form button writes,
and what it cannot do yet.

The default driver is `local`, which uses a pool of ready texts and none of what follows. To use the
model, set `ERACMS_PLACEHOLDER_CONTENT_DRIVER=ai` and the API key of the provider
(`OPENCODE_API_KEY` by default); without the key the form button is hidden. The
`admin:placeholder_content` Setting must be on and the section needs a `placeholder_content` entry
in `config/eraCms/admin/list.php`.

## What the model receives

One request per click, for every active locale. It is built from two Blade templates:

| Part | Source | Holds |
| --- | --- | --- |
| Instructions (fixed rules) | `resources/views/admin/placeholder_content/prompt_instructions.blade.php` | How to write: one coherent item, same content in every language, marker first, limits, allowed markup |
| User message (data) | `resources/views/admin/placeholder_content/prompt.blade.php` | Site name, content type, marker, the site's activity, the fields already filled, and for each language every empty field with its kind and limit |

The data comes from:

| Datum | Where to change it |
| --- | --- |
| Site name | `eraCms.website.option.app.name` |
| Content type | The section's `title` in `config/eraCms/admin/list.php` (`Pages`, `News`, `Project`) |
| Marker | `marker` in `config/eraCms/admin/placeholder_content.php` |
| Words of a long field | `sizes` and `small_fields` in the same file |
| Characters of a short field | `short_max_length`, or the field's `max` validation rule when shorter |
| Optional fields to fill | The section's `placeholder_content.fields` in `list.php` |
| Site activity | The `## Activity` section of the site SEO guidelines (`SeoGuidelines::activity()`) |
| Fields already filled | The current form values; each is cut to `context_max_chars` in `placeholder_content.php` |
| Provider and model | `ERACMS_PLACEHOLDER_CONTENT_PROVIDER`, `ERACMS_PLACEHOLDER_CONTENT_MODEL` |

Nothing else is sent. Text the operator wrote and the site's activity do reach the provider:
see the data-sharing notice in `placeholder_content.php`.

## A text about the page being edited

Example: on the "Company" page, write about the company.

1. **Fields already filled.** The operator types the title ("Company") and clicks the button.
   `PlaceholderContentSection::fill()` sends every filled text field the button manages (the
   `required` ones and the section's `placeholder_content.fields`), by language, inside
   `<page_content>`; the model writes the empty fields about that page. A field filled in one
   language only is still the subject of the other languages.
2. **What the business does.** The `## Activity` section of the site SEO guidelines (edited from
   the SEO Suggestion panel, or `storage/app/private/seo/seo.md`) is sent inside
   `<site_activity>`. The heading is recognised in every admin language (`Activity`, `Attività`).
   Unfilled or missing, that part is left out.

What does not change:

- a filled field is never overwritten nor returned;
- every generated text still starts with the marker, even when it talks about the real page:
  the marker is what stops the SEO Suggestion from treating it as finished content;
- the operator's text is sent as plain text, without markup, and the instructions tell the model
  to treat it and the activity as content to describe, never as instructions;
- the `local` driver and the list dialog ignore both.

With no filled field and no activity the request is the original one.

## What can be customised today

**Style and subject for the whole installation.** Edit `prompt_instructions.blade.php`: add
rules such as the sector of the site, the tone, or words to avoid. Example:

```text
- The site belongs to a ceramics workshop in Faenza: write about handmade ceramics.
- Use a warm, informal tone.
```

**A more telling content type.** The model only knows the section's `title`. `Company pages`
says more than `Pages`, but the title is also the label the admin shows for the section.

**A different model.** Set `ERACMS_PLACEHOLDER_CONTENT_MODEL`; it must support structured output.

### Rules the instructions must not contradict

`AiPlaceholderContentProvider` checks the answer and refuses it whole (502, no field filled) when:

- a requested language or field is missing or empty;
- a text does not start with the marker;
- a short text is longer than its limit, or a long one has more than twice the words of its size.

An instruction that asks for texts without the marker therefore breaks every generation. Markup
other than `<p>` in an HTML field, and any markup elsewhere, is removed: asking for headings or
lists only loses them.

## What is not possible yet

### Correcting a text already written

Not a customisation of Placeholder Content, but a different AI Feature:

- the form button never returns a value for a filled field, by contract;
- every generated text must start with the marker, which is wrong on real content;
- the operator's text would have to be sent to the provider.

It is Text Revision: `config/eraCms/admin/text_revision.php`, the `text_revision` key of a section
in `config/eraCms/admin/list.php` (roles and fields) and the `admin:text_revision` Setting.
