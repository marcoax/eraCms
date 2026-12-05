---
paths:
  - 'resources/js/components/admin/**'
  - 'resources/js/admin/**'
---

# Components Admin

## Admin selectors share the input surface
Segmented controls, chips and language/option selectors in the admin use the same surface as inputs: `border border-input bg-card` (see `.form-control` in resources/css/admin/form.css). The selected item is `bg-accent text-accent-foreground font-semibold`. Never a bare `bg-muted` container or `bg-muted`/`bg-card` as the selected state: on a card it is nearly invisible, above all in dark mode. Check light and dark before calling it done.

## Admin calls go through adminRequest
Every admin frontend HTTP call uses `adminRequest()` from `resources/js/admin/admin-request.ts` (CSRF, envelope/json/html parsing, confirm, error notification, upload progress). Never `fetch`, `axios` or `XMLHttpRequest` directly. If a call needs something adminRequest lacks, extend `AdminAction` instead of bypassing it.

## Client/server limits have one source, on the server
A limit both sides enforce (max items, max length) is defined once server-side, as a constant used by the FormRequest rule, and passed to the component as a prop. Never hard-code the same number in TS: the two drift and the client starts sending requests the server rejects with 422.

## Content sheets are full width below sm
`ui/sheet` SheetContent caps width at `max-w-[calc(100vw-2rem)]` (fine for the nav drawer). A sheet holding forms or content overrides it on mobile: `w-full max-w-none sm:w-[<n>px] sm:max-w-[calc(100vw-2rem)]`, so it fills the screen below 640px instead of leaving a backdrop strip.
