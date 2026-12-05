---
paths:
  - 'app/eraCms/Admin/**'
---

# Era Cms Admin

## Enums live in Admin/Dictionary
Shared enums are backed string enums in `app/eraCms/Admin/Dictionary/`, the typed counterpart of the admin section config. Put a new shared enum there rather than creating `app/Enums`; keep an enum beside its own subsystem only when nothing else uses it. Name it for the concept (`…Type`, `…Method`), not with a `Dictionary` suffix.

## Reasoning goes in names, references and tags, not prose comments
In `app/eraCms/Admin/**`, record the reason behind code as a method or variable name, a PHPDoc `@see`/`@link` to an existing file, ADR, symbol or URL, or a description on the same line as a `@param`/`@return` tag. `tests/Unit/Admin/AdminCommentComplianceTest.php` rejects any other new comment, including a reworded baselined one, against `admin-comment-baseline.json`. Removing a baselined comment means removing its entry too.
