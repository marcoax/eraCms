---
paths:
  - '**/*.blade.php'
---

# Blade Php

## Prepare view data outside Blade
Prepare derived view data, configuration lookups, queries, and authorization decisions in the owning controller, view model, or PHP component; for a partial included from several views, a view composer in `app/View/Composers/`. Pass prepared values explicitly to Blade views and includes. Keep Blade focused on rendering: use its display conditionals, loops, and formatting rather than PHP blocks that prepare view data.
