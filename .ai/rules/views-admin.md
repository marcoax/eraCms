---
paths:
  - '**/resources/views/admin/**'
---

# Views Admin

## Reuse the admin detail layout and action sidebar
Admin detail views extend `admin.master` and reuse the existing action bar and `admin.common.side_bar_action`, preserving model-specific sidebar overrides with `@includeFirst`. Follow `resources/views/admin/views/ai_generation.blade.php` and `app/eraCms/Domain/Store/resources/views/admin/views/order.blade.php`: one column below `lg`, then `minmax(0,1fr) 300px`; keep `#right-sidebar` before the content on small screens and on the right at `lg`. Read-only details retain Back to list without write controls; navigation uses the resolved Admin Section (see `.ai/rules/tools.md`). Verify the detail and its return link in a real browser at 390px and desktop.
