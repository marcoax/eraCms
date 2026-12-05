---
paths:
  - app/eraCms/Domain/**
  - app/eraCms/Builders/**
---

# Domain Structure & Naming

Decide up front whether the feature needs a Presenter, a Builder, or both. Look for a
similar Domain and follow it rather than inventing a shape.

Location: `app/eraCms/Domain/`

```
Domain/
├── Product/
│   ├── Action/              # Single-purpose classes, one public execute()
│   ├── Contracts/           # Interfaces
│   ├── Facades/             # Laravel facades
│   ├── Resources/           # API Resources
│   ├── Service/             # Business logic
│   ├── Traits/              # Reusable traits
│   ├── ProductPresenter.php # Presentation accessors mixed into the model
│   └── ProductViewModel.php
```

Examples in place: `app/eraCms/Domain/Media/Action/DeleteMediaAction.php`,
`app/eraCms/Domain/Article/ArticlePresenter.php`.

## Naming

Class names are derived from the model, so a reader can guess the file from the model
and the role:

| Role | Name | Location |
| --- | --- | --- |
| Eloquent builder | `{Model}Builder` | `app/eraCms/Builders/` |
| Presenter trait | `{Model}Presenter` | `app/eraCms/Domain/{Model}/` |
| View model | `{Model}ViewModel` | `app/eraCms/Domain/{Model}/` |
| API resource | `{Model}Resource` | `app/eraCms/Resources/`, `Domain/{Model}/Resources/` |
| Action | `{Verb}{Noun}Action` | `app/eraCms/Domain/{Model}/Action/` |

`Service/` is a folder, not a suffix: a class in it is named for what it does
(`ProductSearchService`, `MultiWordsSearcher`).

Strays exist — `RegisterUser` (no `Action` suffix), `SubscribeNewsletter` alongside
`SubscribeNewsletterAction`. Follow the table, not the strays.

## Query methods are builder methods, not model scopes
Reusable query logic goes in `{Model}Builder extends EraCmsBuilder` as a plainly named method returning `static` (`published()`, not `scopePublished()`), wired to the model with `#[UseEloquentBuilder]`. Do not add `scopeX()` methods to models, and do not reintroduce a repository layer: the legacy one under `Website/Repos` was removed, its `getBySlug()` replaced by `EraCmsBuilder::findBySlug($slug, app()->getLocale())`.

This covers ordering too: an `orderBy()` a second call site would repeat belongs in the builder (`CartItemBuilder::list()`), not inline at the call site. For eager loading the default is the opposite — see the `with()` section in `.ai/rules/models.md` and its one exception.

## Stripping HTML: inline tags join, block tags separate
When HTML is reduced to plain text for matching or prompts, replace only block-level tags and `<br>` with a space; drop inline tags (`strong`, `em`, `span`, `a`…) with no space. Otherwise `Lo<strong>rem</strong>` becomes `Lo rem` and text matching (e.g. Placeholder Content markers) silently misses it.
