---
paths:
  - 'tests/**'
---

# Tests

## Convention checks are reflection tests in tests/Unit
Codebase-wide conventions are locked by reflection tests in `tests/Unit` named `*ComplianceTest`, extending `PHPUnit\Framework\TestCase` directly so they need no application boot or database. When you introduce a convention that must hold across many classes, add or extend one of these rather than relying on review alone.

## Test paths mirror the class under test
Where possible, a test lives at the path of the class it tests: `app/eraCms/<Path>/<Class>.php` → `tests/{Feature,Unit}/<Path>/`, with the matching namespace. When a class moves or its folder is removed, move its tests with it.
Example: `app/eraCms/Api/User/V1/TagsController.php` → `tests/Feature/Api/User/V1/TagTest.php`.
