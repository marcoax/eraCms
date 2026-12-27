# Admin Section generator

`php artisan eracms:make-module` generates a new Admin Section, with the model and everything it needs, from a JSON spec. The command keeps its historical name; what it produces is an Admin Section, as defined in [GLOSSARY.md](../GLOSSARY.md). Output is deterministic: every file comes from the stubs in `stubs/eracms/`. The `eracms-admin-module` skill drives the same command for coding agents, and the `admin_module_plan` tool of the local [MCP server](configuration.md#admin-api-and-mcp) returns the same plan, read-only, from the spec passed as arguments.

## Usage

```bash
php artisan eracms:make-module --spec=/tmp/workshop.json --dry-run   # plan only, writes nothing
php artisan eracms:make-module --spec=/tmp/workshop.json --dry-run --json
php artisan eracms:make-module --spec=/tmp/workshop.json             # generate
php artisan migrate
php artisan test --compact tests/Feature/Admin/WorkshopAdminTest.php
php artisan eracms:schema-parity                                     # MySQL only
```

Keep the spec outside the repository. An invalid spec or a collision exits non-zero, lists every problem and changes no file. `--json` prints the plan as JSON; without `--dry-run` it still generates.

## Spec

```json
{
  "version": 1,
  "entity": "Workshop",
  "roles": ["su", "admin"],
  "labels": {"it": "Workshop", "en": "Workshops"},
  "fields": [
    {"name": "title", "type": "string", "required": true},
    {"name": "category", "type": "belongsTo", "model": "Category", "required": true},
    {"name": "published_at", "type": "publicationDate"},
    {"name": "image", "type": "image"},
    {"name": "description", "type": "html"},
    {"name": "starts_at", "type": "datetime", "label": {"it": "Inizio", "en": "Starts at"}},
    {"name": "price", "type": "decimal", "precision": 8, "scale": 2}
  ]
}
```

| Key | Required | Notes |
| --- | --- | --- |
| `version` | yes | `1` |
| `entity` | yes | Singular StudlyCase |
| `roles` | yes | Non-empty list of admin roles |
| `labels` | yes | `it` and `en` |
| `fields` | yes | `name` (snake_case), `type`, optional `required`, `nullable` (defaults to `!required`; always true for `image` and `publicationDate`, where `required` governs only the form), `label` (`{"it": ..., "en": ...}`), type options |
| `section` | no | Dashboard Group, default `cms`; a new one must first be declared under `groups` in `list.php` |
| `builder` | no | `true` generates `app/eraCms/Builders/<Entity>Builder.php`; default `EraCmsBuilder`; implied by a `publicationDate` field |
| `order_by` | no | `{"field": "...", "direction": "asc\|desc"}`, default `id DESC`; must name a field |

Rejected: declaring `is_active`, `id` or timestamps (always generated); unknown keys; control characters in any string; `{{`, `}}`, `<` or `>` in labels; a relation name ending in `_id` (the column gets the suffix) or matching a method of `Model`, `HasFactory` or `HasFieldSpec`, or of `Mediable` when the spec has an `image` field; the `domain` option on a relation to a model other than `Domain`; a related model that does not use `HasFactory`, or whose table is not in `db/era_install.sql`; two fields resolving to the same column; an `image` field not named `image`, a `publicationDate` field not named `published_at`, or either with a false `nullable` (`false`, `0`, `"0"`).

## Field types

| Type | Column | Form object | Options |
| --- | --- | --- | --- |
| `string` | `string` | `InputObject` | |
| `text` | `text` | `TextAreaObject` | |
| `html` | `text` | `WysiwygObject` | |
| `integer` | `integer` | `NumberObject` (`integer` rule) | |
| `decimal` | `decimal` | `NumberObject` (`decimal` + range from precision) | `precision`, `scale` (both required) |
| `boolean` | `boolean` | `CheckBoxObject` | |
| `date` | `date` | `DatePickerObject` (`d-m-Y`) | |
| `datetime` | `dateTime` | `DatePickerObject` (`d-m-Y H:i`) | |
| `publicationDate` | `published_at` `date`, nullable | `DatePickerObject` (`d-m-Y`) | |
| `email` | `string` | `EmailObject` | |
| `image` | `image_media_id` → `media`, nullable, `ON DELETE SET NULL` | `FileManagerObject` (`collection: 'images'`) | |
| `document` | `string` | `MediaDocUploadObject` | |
| `belongsTo` | `<name>_id` + foreign key | `RelationObject::category()` for `Category`, `RelationObject::domain()` with `domain`, else `RelationObject` | `model` (required, in `App\Models`), `domain` (only with `model: Domain`) |

The admin list shows every field except `text`, `html` and `document`; a `belongsTo` column shows the related `title`. The first `string` or `email` field becomes a text filter.

`belongsTo` reads the related key type from `db/era_install.sql`: `bigint` → `foreignId()->constrained('<table>')`, `int unsigned` → `unsignedInteger` + `foreign()`.

## Content conventions

Shared with News and Courses:

- **Category**: a `belongsTo` to `Category` uses `RelationObject::category()` and is the first form field and list column after `id`.
- **Labels**: every field gets `admin.label.<name>` in `it` and `en` when the key is missing, in the alphabetical body of the `label` array; the text is the field's `label`, else the name as words (`contact_email` → `Contact email`). Existing keys are kept, whatever the spec says.
- **Cover Image**: `image` is the Cover Image from the Media Library, as on News: the model uses `Mediable` (`imageMedia` relation), the list shows a `relation_image` column and `Media::COVER_IMAGE_REFERENCES` gains the table, so a media in use is not deleted.
- **Publication date**: `publicationDate` creates `published_at` (`date`, as News; empty = published at once) and generates the builder, whose `published()` filters with `FiltersByPublicationDate::publicationDateReached()`; order website listings with `latestByPublicationDate()` (undated records sort by `created_at`).
- **Factory**: an optional relation (not `required`, nullable) or Cover Image stays `null`; a required one is created.

`--dry-run` shows them: column order, the form object (`RelationObject::category()`, `FileManagerObject (Cover Image)`), one `Label` line per added label, `app/Models/Media.php` under Modify and the `Builder:` line.

`is_active` is always added: boolean column, default `1`, checkbox, list column and filter.

## Output

| File | Content |
| --- | --- |
| `database/migrations/<date>_create_<table>_table.php` | Table; `up()` only |
| `db/era_install.sql` | Matching `CREATE TABLE` and `migrations` row, in alphabetical position |
| `app/Models/<Entity>.php` | Model with `getFieldSpec()` via `DataTypeFactory` |
| `database/factories/<Entity>Factory.php` | Factory using `$this->faker` |
| `app/eraCms/Builders/<Entity>Builder.php` | With `builder: true` or a `publicationDate` field |
| `config/eraCms/admin/list.php` | Admin Section, inserted after the last section of the same group |
| `resources/lang/{it,en}/admin.php` | `models.<key>` and missing `label.<field>` keys, inserted in alphabetical position |
| `app/Models/Media.php` | `COVER_IMAGE_REFERENCES` entry, with an `image` field |
| `tests/Feature/Admin/<Entity>AdminTest.php` | List, create, store, edit, update, delete; validation case when a field rejects an empty form |

Names: table = snake plural (`lesson_plans`); Admin Section and label key = `strtolower(Str::plural(Entity))` (`lessonplans`), as `AdminUrl::to()` and `AdminSectionConfig::label()` expect.

Section defaults: `edit`, `create`, `delete` on; `copy`, `export`, `selectable`, `preview`, `view` off; no media, SEO or block panels; sidebar `home: true`; top bar `show: true`, `action: ['add']`; no template; AI features off.

Existing entries are never reordered. After writing, the command runs `php -l` on generated PHP and reloads the config. If a write or check fails, it restores the shared files, deletes the created ones and reports any path it could not roll back.

## Not covered (v1)

Translatable fields, slug, SEO fields, many-to-many relations (tags), `sort`, date ranges, templates, builder methods beyond `published()`, the Media and SEO panels (`showMedia`, `showSeo`), list filters and export beyond `is_active` and the first text field, a default date on `published_at`. Add them by hand after generating, following `.claude/skills/eracms-admin-module/references/`.

## Discarding a generated Admin Section

Generated migrations have no `down()`. Drop the table by hand if it was migrated. With an `image` field, also remove the `'<table>' => 'image_media_id'` entry from `Media::COVER_IMAGE_REFERENCES` in `app/Models/Media.php`: the commands below do not restore that file. Then, with no other uncommitted work under `config`, `db` or `resources`, run:

```bash
git checkout -- config db resources
git clean -nd app database tests   # review, then run with -fd
```
