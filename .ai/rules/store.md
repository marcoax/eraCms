---
paths:
  - 'app/eraCms/Domain/Store/**'
  - 'tests/Feature/Store/**'
---

# Store

## Callback tests replay the provider's request
For payment redirects and webhooks, build the test URL exactly as the provider does (path + query), not with the most convenient `route()` call.

## One computation, one rounding
When the same amount is computed in two places (cart and order, page and API), route both through the same function and add a test that compares them with inputs that expose rounding (e.g. 3-decimal prices). Grep for client-side recomputations too (e.g. `price * quantity` next to the server total).
