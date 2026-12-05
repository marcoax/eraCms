---
paths:
  - 'app/**/Controllers/**'
---

# Controllers

## Controllers are single-action and invokable
Every new controller is a single-action invokable controller: one `__invoke()`, no other public methods, named for the action (`CouponValidateController`, `PostCreateController`, `CoursesController`). Route it with `Route::get($uri, XController::class)`.

When refactoring an existing multi-action controller, split it into one invokable controller per action rather than adding a method to it. Opportunistic, not a sweep: 14 of the 70 controllers in scope are already invokable, the rest go as their files are touched.

Keep the action thin — resolve input, hand off to a ViewModel, Action or Service, return the response. A public helper next to `__invoke()` (e.g. a slug resolver) is the tell that logic is in the wrong module.

## The admin controllers are exempt
`app/eraCms/Admin/Controllers/**` — including `Admin/Controllers/Api/`, the admin's own session API that the grid, the forms and the file manager call — keep their multi-action shape. Do not split them, and do not treat them as counter-examples to the rule above.

They are resource controllers driven by the section configuration in `config/eraCms/admin/`: the actions share the section context, the field spec and the permission checks, and one class per action would duplicate that resolution N times (`AdminPagesController` alone has 14 actions). Adding an action to one of them is correct.

Anything else under `app/` follows the invokable rule, including a new admin-adjacent endpoint that does not belong to a configured section.

## Read request data from validated(), never raw input
A controller backed by a FormRequest reads its data with `$request->validated('key', $default)`, not `input()`/`all()`. The rules then define the accepted shape (keys, types, caps) and nothing unvalidated reaches the domain. Do not rebuild or re-cast validated arrays: validation already drops unknown keys.
