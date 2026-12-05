---
paths:
  - 'database/migrations/**'
---

# Migrations

## Omettere il metodo down nelle migration
Nelle nuove migration implementare solo `up()` e omettere sempre il metodo `down()`.

## Schema lives in two files: migrations and db/era_install.sql
`EraDbInstall` (`php artisan eracms:seed`) installs the database by importing `db/era_install.sql` with `DB::unprepared()`. It never runs the migrations. So the dump is the schema every real installation has, and the migrations are the schema only the test suite has — nothing compares the two.

Any schema change must be applied to both: the creation migration (or a new one) and `db/era_install.sql`. A migration alone is invisible to installations; a dump edit alone is invisible to tests.

This divergence is not hypothetical: the `media` table had `name`, `created_by` and `updated_by` only in the migration, and `title`, `alt`, `description`, `locale` only in the dump.

## Declare foreign keys with explicit tables and preserve schema
Always specify the referenced table. Prefer foreignId('user_id')->constrained('users') only when the existing column type and constraint are compatible; retain foreign()->references()->on() when required, without changing column types to fit the style. Do not use foreignIdFor(): migrations must remain independent of model classes (a project choice, not a Laravel prohibition). Apply to new and existing migrations, preserving column attributes/nullability, references, constraint names, indexes and ON DELETE/ON UPDATE actions. A lone foreignId() is not a constraint: do not add one during syntax normalization. Syntax-only refactors leave db/era_install.sql unchanged; real schema changes still require synchronization. Track pre-existing schema defects separately.
