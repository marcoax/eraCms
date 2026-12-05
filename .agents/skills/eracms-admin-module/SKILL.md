---
name: eracms-admin-module
description: >
  Scaffolds a new eraCms Admin Section through php artisan eracms:make-module —
  migration, model with getFieldSpec(), section config, labels and tests. Use when an entity has to become manageable from the
  eraCms backend: "create admin section for X", "new admin entity", "I need to
  manage X from the backend". Not for changing an existing section's fields, and not for admin
  work outside eraCms.
disable-model-invocation: true
---

# eraCms Admin Section

Source of truth is the project's own rules — read `.ai/rules/admin.md`, `.ai/rules/models.md` and
`.ai/rules/migrations.md` before writing anything. This skill only sequences the work and records
the traps those files don't cover.

Answer in the language of the user's message.

## 1. Scope

Ask only for what the message doesn't already say:

- entity name (singular) and its fields with DB types
- relations (`belongsTo Category`, M2M with `Tag`, …)
- **roles** — always ask, never assume
- translatable? if yes, which fields

These have defaults: state them in the plan instead of asking, unless the user wants to tune them.

| | Default |
|---|---|
| Dashboard Group | `cms` (spec key `section`) |
| Actions | `edit`, `create`, `delete` on; `copy`, `export`, `selectable`, `preview`, `view` off |
| Edit panels | `showMedia`, `showSeo`, `showBlock` off |
| List order | `id DESC` (spec key `order_by`) |
| Sidebar | `home: true`, top-bar `show: true`, `action: ['add']` |
| Builder | `EraCmsBuilder`; `"builder": true` only for domain query logic |
| Template | none (uses `admin.edit` / `admin.view`) |
| Placeholder Content | off — `placeholder_content` entry in the section's `list.php`, see admin-config.md |

## 2. Preview — plan mode

Pass the answers as structured spec v1 arguments to `admin_module_plan`. Use its input schema for the supported fields and options. Resolve reported problems and rerun the tool. Prefer `image` (Cover Image from the Media Library) and `publicationDate` to `Domain` relations and legacy uploads. Present the planned files, columns, form fields and defaults.
Create no files in plan mode — even if the user asks to skip the plan or "just write the files".
In that case present the plan anyway, say it is required, and wait for explicit confirmation.
This overrides the "Instruction priority" rule in `AGENTS.md` for this skill only.

## 3. Generate

After confirmation save the approved tool arguments as JSON outside the repository and run
`php artisan eracms:make-module --spec=/tmp/[entity].json`. It writes the migration and the
matching `CREATE TABLE` plus `migrations` row in `db/era_install.sql`, the model with
`getFieldSpec()`, the factory, the builder if asked or implied, the section in `config/eraCms/admin/list.php`,
the `admin.models.[entities]` and missing `admin.label.[field]` labels in `it` and `en`, the
`Media::COVER_IMAGE_REFERENCES` entry for an `image`, and `tests/Feature/Admin/[Entity]AdminTest.php`.
It lints the PHP and reloads the config; if a write or a check fails it restores the shared files and
deletes the created ones, reporting any path it could not roll back.

Spec v1 does not cover translatable fields, slug, SEO, M2M relations, templates or builder methods beyond `published()`. Add them
by hand after generating, following:

| What | Read |
|---|---|
| Migration and `db/era_install.sql` | `.ai/rules/migrations.md` — both files, always; no `down()` |
| Model | [references/model.md](references/model.md) |
| Section config | [references/admin-config.md](references/admin-config.md) |
| Tests | `tests/Feature/Admin/CourseAdminTest.php`; route by name, not by URL literal |

A seeder only when the user asks for one — the project has two, it is not the house pattern.

## 4. Close

```bash
php artisan migrate
php artisan test --compact tests/Feature/Admin/[Entity]AdminTest.php
vendor/bin/pint --dirty --format agent
```

Summarise files created and modified plus test results. Offer the full suite. Do not call the task
done while a test is red — fix it with the user first.
