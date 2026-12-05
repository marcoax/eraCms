---
paths:
  - app/eraCms/Tools/**
  - resources/views/**
---

# Global Helpers & Tool Classes

Declared in `app/eraCms/Tools/ma_helper.php`.

```php
// Images — era_image_url() is the single API; the ma_get_image_* family is legacy
era_image_url($src, config('eraCms.image.thumbnail'))   // sized variant, generated + cached
ma_get_doc_from_repository($doc)                        // document URL

// Localization
get_locale()  ·  url_locale($url)

// Admin URLs — ma_get_admin_{list,create,edit,editmodal,delete,copy}_url($model)
//              ma_get_admin_section_url($segment, $section, $extraParameters, $id)

// Misc
store_currency()  ·  ma_sluggy($string)
```

`AdminUrl` builds every admin URL: `basePath()`, `action($segment)`,
`to($segment, $model, $extraParameters, $id)` and
`toSection($segment, $section, $extraParameters, $id)`. `to()` derives the section
key from the model plural; when the caller already knows the section, use
`toSection()`, because two sections may share a model (`custom_resources` and
`examples` both name `Example`). The `admin_resolve_*` and
`ma_get_admin_*_url()` helpers are one-line shortcuts over it, so the tests
live on the module.

**Tool classes:** `StringHelper`, `Features`, `AdminUrl`, `IconSet`, and the media
classes in `app/eraCms/Tools/Media/`: the image pipeline (`ImageGenerator`,
`ImageVariantRequest`) and the two upload modules, `MediaFileUpload` for multipart uploads
and `CroppedImageUpload` for data URIs. The upload modules are stateless — one `store()`
call, one array out — and the caller decides whether there is a file to store: an absent
upload never reaches them.

**Translations** live in `resources/lang/{locale}/` (plus `resources/lang/{locale}.json`),
not in Laravel's default `lang/`.

`PreviousNextItem` is the prev/next pagination of a detail page, for any model: one static
`around($current, $sequence)` over a sequence the caller already loaded in listing order,
circular, `null` when there is nothing to link. Not a trait: it keeps no state on the model.

`IconSet` is the one stateful tool: it holds the surface the current request renders
for, so `<x-ui.icon>` resolves its set from `eraCms.admin.option.icons` instead of the
website key. The surface is declared by the `adminiconset` middleware on the admin route
group, never deduced from the route or the request; outside an admin request — website,
queue, console — it stays website.

`CodeGeneratorHelper` is the code generator: one public entry, `handleGenerator($recipe,
$prefix)`, recipe in and code out. Character classes and options live for the duration of
the call only, so an instance can serve a second recipe. A recipe whose length cannot hold
one character per required class raises `InvalidArgumentException`; a unique code the
generator cannot free within `MAX_ATTEMPTS` draws raises `RuntimeException`.
