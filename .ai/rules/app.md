---
paths:
  - 'app/**'
---

# App

## Authorization is role-based, no Gates or Policies
This project has no Policies and no Gates. Authorize by role: the `Admin*Role` middleware on admin routes, `hasRole()` from `EraEntrustUserTrait` or the `cmsUserHasRole()` helper in code, and `'roles' => [...]` in the admin section config. Do not introduce `app/Policies` or `Gate::define`. Note that `EraEntrustUserTrait` overrides `can()` with a role check, so it does not consult the Gate.

## Never call facades through the root alias
Always import the facade class (`use Illuminate\Support\Facades\Auth;` then `Auth::user()`). Never `use Auth;` or `\Config::get()`, `\Lang::has()`, `\Storage::disk()`, `\SEO::setTitle()`.

Root aliases are registered at runtime by Laravel's AliasLoader from `config/app.php`, so PHPStan only resolves them when Larastan's `bootstrap.php` boots the application. When that boot is skipped or fails, the same code reports `Call to static method x() on an unknown class Y` (class.notFound) — and when it succeeds those baselined entries match nothing and `composer analyse` fails with `ignore.unmatched` on files the commit never touched. The baseline flips red in both directions without anyone editing the code.

The same broken boot also surfaces as `Undefined constant "Larastan\Larastan\LARAVEL_VERSION"` at `LarastanStubFilesExtension.php:25`: that constant is defined only by Larastan's bootstrap file after `$app` boots.

Cleared on 2026-08-31 across 14 occurrences (`6510bee3` for `Auth`, then `\Config`, `\Storage`, `\Lang`, `\Validator`, `\Schema`, `\SEO`). Keep it at zero: `grep -rnE '(^|[^A-Za-z0-9_\\])\\[A-Z][A-Za-z]*::' app/` must stay empty apart from fully-qualified vendor namespaces.

## Choose validation entry points by input and adopt progressively
Adopted decision: use FormRequest for HTTP validation that is substantial, reused, or clearer outside the controller; use $request->validate() for a small set of endpoint-local rules. Use Validator for HTTP-independent input, including Actions, services, and commands callable outside the web; choose by input and contract, not directory name.

Place new FormRequest classes in the Requests group of their area. Apply this convention to new code and validation already touched by a relevant change. Existing discrepancies are migration debt: no bulk conversion or immediate relocation of legacy request classes is required.

During migrations preserve authorization, rules, messages, redirects, error bags, status codes, and payloads. Preserve the field-configuration-driven validation in AdminFormRequest and AdminCrudFormRequest. Observable corrections require reproduction and a separately scoped change.

The validation mechanism does not determine the error contract. Validator::make(...)->validate() throws ValidationException on failure and enters the exception handler; returning errors directly after fails() bypasses that path. Inspect failedValidation() overrides: BaseApiFormRequest in Api/User/V1/Requests throws HttpResponseException with a legacy payload, so extending it does not guarantee JSON:API field errors. V1 resource endpoints must retain the JSON:API error contract (see .ai/rules/api.md and docs/api/json-api-conventions.html); RPC auth and user retain their legacy contract. Do not use the legacy base indiscriminately for V1 resources.

## Call methods on new instances without wrapping parentheses
Since PHP 8.4, write `new X()->method()` instead of `(new X)->method()` (same for `::` and property access); the constructor parentheses are required. Apply to new code and lines already touched by a change; the ~122 existing occurrences are converted only mechanically (Rector), never by hand as a side effect.

## Custom exceptions end in Exception
Every custom exception class name ends in `Exception` (e.g. `SeoSuggestionFailedException`), as all the others in app/ do.
