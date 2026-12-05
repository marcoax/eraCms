---
paths:
  - 'app/eraCms/Resources/**'
  - 'app/eraCms/Domain/*/Resources/**'
  - 'app/eraCms/Api/**'
  - routes/api.php
  - 'routes/api/**'
  - bootstrap/app.php
  - routes/web.php
  - 'routes/**'
  - config/cors.php
  - 'config/eraCms/api/**'
---

# API Resources & V1 JSON:API

**Locations:** `app/eraCms/Resources/`, `app/eraCms/Domain/*/Resources/` ·
**Versioning:** `/api/v1/`

## Two APIs, one switch each
| API | Path | Controllers | Routes |
| --- | --- | --- | --- |
| User API (website users, their apps) | `/api/v1` | `App\eraCms\Api\User\V1\` | `routes/api/user.php` |
| Admin API (operator tokens, `admin-api` guard) | `/api/admin/v1` | `App\eraCms\Api\Admin\V1\` | `routes/api/admin.php` |

`routes/api.php` mounts each file only when its switch is on: the `user-api` Capability
(`ERACMS_USER_API`) for the User API, `admin.enabled` in `config/eraCms/api/routes.php` for the
Admin API; a switched-off API registers none of its routes, only
an any-method catch-all on its prefix that answers 404 as JSON:API (`Route::fallback()` is
GET-only, so writes would answer 405). Switched off, auth/user lose their legacy error shape. JSON:API support shared by both lives in
`App\eraCms\Api\Support\`.

The admin's own session API (`routes/admin/api.php`, `/{admin}/api/*`, controllers in
`App\eraCms\Admin\Controllers\Api\`) is neither of the two: it serves the admin Vue app,
does not depend on the switches and keeps its own error shape.

CORS (`config/cors.php` `paths`) covers `api/v1/*` only: the Admin API stays out of CORS,
so no browser on another origin may call it, whatever `CORS_ALLOWED_ORIGINS` lists.

`/api/v1/news` answers in JSON:API, and **every** V1 resource route answers errors that
way — see `app/eraCms/Resources/NewsResource.php` and `app/eraCms/Api/Support/JsonApiError.php`.

**Creating or converting a V1 Resource: follow `docs/api/json-api-conventions.html`.**
Its numbered rules, the endpoint checklist and the minimum test matrix are binding — a review
cites them by number, and a rule broken by a diff is a blocking finding. Deviations belong
in that document's section 9, not in a comment. Read it before touching a Resource, not
after.

The hybrid is deliberate: V1 routes other than `news` already return JSON:API **errors**
while their success payloads are still plain `JsonResource`. Do not take one of those
resources as a template for new V1 work.

The rules below are not about API work at all. They are traps you spring by editing
the files they name.

- **One `respond()` slot per application.** `bootstrap/app.php` registers a single
  `$exceptions->respond()` callback (`$finalizeResponseCallback`, singular) that rewrites
  User API resource errors and every Admin API error as JSON:API. Registering a second one silently discards the first.
  Whoever needs response finalization next shares that closure.
- **Do not remove `Route::fallback()` from `routes/api.php`, nor move it into one of the
  `routes/api/*.php` files.** It is the only one for both APIs, and it is what makes an
  unknown API URL answer 404 as JSON:API. It looks redundant next to
  the site-wide fallback in `routes/web.php`, but without it every unknown API URL is
  redirected to the homepage and the error never reaches the handler — so it never comes
  out as JSON:API. No test outside the V1 error suite will notice.

## Mount the V1 API once, from routes/api.php
The V1 controllers are mounted once, by `routes/api.php` from `routes/api/user.php`, under `/api/v1/*`. Do not add a second, locale-prefixed mount in `routes/web.php` — one existed in the past and was removed.

V1 negotiates the locale from `Accept-Language` (the `localone` middleware on the V1 mount in `routes/api.php`, which also returns `Content-Language`), never from a URL segment. A locale-prefixed mount duplicates that seam and contradicts it: `Accept-Language: it` on `/en/v1/news` has no right answer.

The removed copy also ran without `auth:sanctum`, without throttling and without route names, and its URLs did not 404 — they fell through the `Route::fallback()` in `routes/web.php` and 302'd to the homepage. `tests/Feature/Api/V1/SingleV1MountTest.php` locks both invariants.

## Web routes live in routes/frontend and routes/admin
`routes/web.php` only dispatches: it groups `routes/admin/index.php` behind the admin path prefix and `routes/frontend/index.php` behind the locale prefix. Add a public route to `routes/frontend/` and an admin route to `routes/admin/`, never to `web.php`. Sub-files are mounted with `Route::group(base_path('routes/frontend/<file>.php'))`.

## Localize public route URIs with transRoute
Public frontend URIs are declared as `LaravelLocalization::transRoute('routes.<key>')`, with the per-locale URI in `resources/lang/{locale}/routes.php`. Add the key to every locale file when you add such a route — a missing key registers the raw key as the URI without raising any error. Hardcode a literal URI only for routes that are not locale-specific.
