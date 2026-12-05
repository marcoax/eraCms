---
paths:
  - 'app/eraCms/Api/User/V1/**'
---

# Developers

## Resolve shared API page sizes centrally
V1 collections that share page sizing must paginate through BaseApiController::paginate(). Resolution order is valid ?per_page= (1-100), valid api:per_page setting, then static::PER_PAGE; invalid client input returns JSON:API 422, invalid settings fall back, and pagination links preserve per_page. Catalogue remains fixed at 24. The setting key is `PER_PAGE_SETTING`; the Admin API controller redeclares it `null`, so `api:per_page` never sizes `/api/admin/v1`.
