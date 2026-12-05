---
paths:
  - 'app/Models/**'
  - 'app/eraCms/Domain/**'
  - 'app/eraCms/Resources/**'
  - 'app/eraCms/Tools/*Presenter.php'
  - 'app/eraCms/Tools/**'
---

# Models, Presenters & Eager Loading

**Reference model:** `app/Models/Product.php` — traits, `$fillable`,
`$translatedAttributes`, `$sluggable` and `getFieldSpec()` in their real form.

**Traits** — reuse the existing ones before writing a new one: `Translatable` (multi-language), `Mediable` (media/images, plus
`thumbnailUrl()`), `HasVariants`, `HasPriceRules`, `HasSeoFields`,
`MaTranslatableHelperTrait`, `HasDateWindow` (`date_start`/`date_end` casts).

**PHP 8 attributes, required on every model:**

- `#[UseFactory(XFactory::class)]` — on all models using `HasFactory`
- `#[UseEloquentBuilder(XBuilder::class)]` — replaces `newEloquentBuilder()`
- `#[ScopedBy(XScope::class)]` — replaces `addGlobalScope()` in `booted()`

Admin form fields (`getFieldSpec()`) and list columns follow `.ai/rules/admin.md`.

Use `is_active` for the stored status flag. `active()` checks only the flag; public callers use
`published()` or `publishedTranslated()` to honor publication and locale constraints.

## Derived values are presenters, never private helpers

A Resource, a controller or a view component **serializes**; it does not derive. Any
method that computes or formats a value — a URL, a date in another format, an excerpt,
a label — belongs to the model side:

- **Specific to one model** → its Presenter trait, e.g.
  `app/eraCms/Domain/News/NewsPresenter.php`.
- **Shared by several** → the trait that already owns the data, the way
  `ImagePresenter::thumbnailUrl()` rides on `Mediable` next to `imageMedia()`. If no trait fits, **propose a
  new one instead of deciding alone** — a helper that looks generic on its first use
  often turns out to belong to one model.

A `private function` inside a Resource is the smell: it hides the value from Blade and
the admin, and the next resource that needs it writes its own copy.

`DatePresenter::isoDate()` is the shared model-side presentation contract for calendar
dates. It formats a model's `date` cast as `YYYY-MM-DD` without a time or timezone; the
calendar-date rules below define when a Resource calls it directly.

## Accessors and mutators use the `Attribute` API, never `getXAttribute()`

Write every new accessor/mutator with the `Attribute` API, and convert the legacy ones
in any file you are already editing. Opportunistic, not a sweep: 58 legacy
`getXAttribute()` / `setXAttribute()` methods remain, they go as their files are touched.

```php
protected function dateStart(): Attribute   // camelCase of the column name
{
    return new Attribute(
        get: fn ($value) => $value ? Carbon::parse($value)->format('d-m-Y') : null,
        set: fn ($value) => $value ? Carbon::parse($value)->toDateString() : null,
    );
}
```

House form: `protected` (22 uses against 12 `public`, and what the Laravel docs use) and
`new Attribute(...)` (30 uses against 4 `Attribute::make`, the one deliberate divergence
from the docs).

Inside the closures read **only** `$value` — the column itself — and
`$attributes['other_column']` for a sibling column, raw.

**Never `$this-><the method's own name>`.** PHP guards magic methods against re-entry per
(object, property): the second access skips `__get`, emits `Warning: Undefined property`
and yields `null`. No recursion, no exception — the accessor silently returns nothing.
This once shipped and made every News / Course / Example date read *and* write as
`null` while the test suite stayed green.

`set:` returns the value to store in the column, or an array `['col' => value, ...]` to
write several. Never a boolean, and never a decision about *whether* to write.

Nullable date columns need an explicit null branch: `Carbon::parse(null)` returns *now*,
not null. A `string` return type on a nullable column is the tell that the null case was
declared impossible instead of handled.

A test proves an accessor only if it reads the property (`$model->date`). Asserting
through `getAttributes()`, `getRawOriginal()` or any raw-reading helper bypasses the
accessor entirely, so green says nothing about it.

## Calendar dates: cast `date`, never `date:Y-m-d`

Every calendar column is `'date'` in `casts()` — News, Example, Course, ProductVariant,
User, plus `HasDateWindow` for Discount and Widget. No model formats a date
in an accessor any more.

**Never add the `:Y-m-d` format argument.** It changes what is *stored*, not just what
`toArray()` prints: the column loses the `00:00:00` that a query binding a `Carbon` still
carries. Under SQLite the two are compared as strings, so `'2026-08-16' >= '2026-08-16
00:00:00'` is false and a course starting today drops out of
`where('date_start', '>=', today())`. Measured: 18 green with `'date'`, 2 red with
`'date:Y-m-d'`.

Each model also carries `@property \Illuminate\Support\Carbon|null $<column>`. Larastan
reads property types from the column types, where a date column is a string, and it only
reads `casts()` with `parseModelCastsMethod: true`, which this project does not enable.

Serving a date outward is a separate decision from casting it. The cast's shape reaches
`toArray()` only; a resource builds its payload by hand, so handing it the `Carbon` would
serialize with a time and shift to UTC — `2026-08-16` leaves as `2026-08-15T22:00:00Z`.
Use `DatePresenter::isoDate()` where the resource declares `@mixin <Model>`, otherwise
`$this-><column>?->toDateString()`. Do not add a `@mixin` just to reach `isoDate()`:
Larastan then flags every accessor the model declares inside a trait.

## Eager Loading: `$with` is for `translations` only

`AppServiceProvider::boot()` enables `Model::automaticallyEagerLoadRelationships()`.
Any relation accessed on a model that came from a collection is loaded **for the whole
collection in one query** — there is no N+1 to prevent by declaring `$with`.

**Rule:** `protected $with` may contain `translations` and nothing else.

`translations` earns its place because every consumer of a translatable model reads
translated attributes, and because it is the one relation whose absence would cause
N+1 everywhere if the global autoloading flag were ever turned off. Every other
relation is read by *some* consumers only.

**Why not the others:**

- **Cost with no benefit.** A relation in `$with` is loaded on every query from every
  surface — API, admin, website — including the ones that never read it. Measured on
  `News`: dropping `tags`, `media` and `imageMedia` took the API index from 7 queries
  to 3 and `show` from 5 to 2, with no query increase anywhere else.
- **It breaks JSON:API.** `JsonApiResource` serializes a relation only when the client
  asks for it via `?include=`. `$with` loads it regardless, so you pay for data that
  never reaches the response. With `$with` clean, automatic eager loading *is*
  include-driven eager loading, for free.
- **The decision belongs to the consumer.** Models are shared between API, admin and
  website, and each needs a different set. A property on the model cannot serve all three.

**Do not replace `$with` with explicit `with()` everywhere either.** Automatic eager
loading already batches per collection, so an explicit call usually buys zero queries
and only adds noise. Add one only when you have measured that it changes the count, or
when the intent genuinely needs documenting.

When you do add one, it goes at the **call site** — the controller or view component
that renders the data — never inside a reusable builder method, which must not decide
what its next caller needs. Use `with()` on a builder, `load()` on a model you already
have:

```php
News::published()->with('blocks')->get();                                  // builder
News::findBySlug($slug, app()->getLocale())?->load('blocks');              // materialised
```

Check whether it is worth it with `DB::enableQueryLog()` and `count(DB::getQueryLog())`.

**One exception: a named opt-in builder method.** When the same measured eager load is
needed by several call sites, it may live in `{Model}Builder` as a plainly named method
that callers opt into, never as a default applied by the builder on its own. The name
must say what it loads, and the method must do nothing else:

```php
// CartItemBuilder
public function withProductGraph(): self
{
    return $this->with(['variant' => fn ($query) => $query->without('product')]);
}

$cart->loadMissing(['cart_items' => fn ($query) => $query->list()->withProductGraph()]);
```

The rule above still holds: the consumer decides, it just says so by calling the method
instead of repeating the `with()`. A builder method that eager loads without being asked
is still wrong.

Two things that look like eager loading but are not:

- `$model->media()->where(...)->get()` runs a fresh query and ignores any eager-loaded
  `media`. Same for `hasImageMedia()`, which uses `->exists()`.
- The admin list derives its own eager loading from the section config:
  `Searchable\WithRelationService` merges `withRelation` with fields of type `relation` —
  **not** `relation_image` — so an image column relies on automatic eager loading.

## Name a morphTo method after the morph, or pass the columns explicitly
`Model::automaticallyEagerLoadRelationships()` is on, and eager loading stores a `morphTo` result under the **relation name** — the first argument of `morphTo()`, not the method name. So `public function media() { return $this->morphTo('model'); }` fills `relations['model']` and leaves `$media->media` null: `->media()->getResults()` returns the object, reading the attribute does not. No error either way.

Either name the method after the morph (`Block::model()`), or keep the domain name and pass the columns yourself: `Media::owner()` does `morphTo('owner', 'model_type', 'model_id')`.

A `morphTo()` with no argument derives the columns from the method name, so a method named after something the table does not have (`media_type`, `media_id`) returns null in silence.

## Admin models implement HasFieldSpec

A model with `getFieldSpec()` implements `App\eraCms\Admin\Contracts\HasFieldSpec` (or `PageMetaContent`, which extends it). Admin sections resolve models through `getAdminModelFromString()`, which throws `InvalidArgumentException` otherwise; PHPStan cannot catch it because the model comes from a config string.

## Media URLs are built on APP_URL, never through asset()
Every URL of a media file (image, variant, document, video, upload, avatar) goes through `era_media_url($path)`: APP_URL + path. Never `asset()` and never `url()` for media.

`ASSET_URL` belongs to the build and may be relative (`/`), which made media URLs relative in the API, Blade and e-mails. Keep `ASSET_URL` empty on installs; `asset()` stays for build and static theme files only.

On shared hosting where `public/` is not the document root, the `/public` segment comes from `ASSET_PUBLIC_PATH=public/`, already carried by the repository paths and disk URLs — not from `ASSET_URL`. An install therefore needs a correct `APP_URL` (host and scheme): a wrong one breaks every media URL.

## Keep models lean: move cohesive feature blocks into a Domain trait
A model holds only its Eloquent wiring: table, fillable/hidden/casts, relations, getFieldSpec() and small mutators. A cohesive block of feature logic (permission checks, boot listeners, form-field builders, the vendor trait it depends on) goes in a trait under app/eraCms/Domain/{Model}/, named for the feature, with its listeners in boot{Trait}() rather than the model's booted(). Example: AdminUser's API token logic lives in app/eraCms/Domain/Admin/AdminApiTokens.php (HasApiTokens, bootAdminApiTokens(), the can*ApiTokens* checks, apiTokensField()), next to AdminAcl and AdminUserPresenter.
