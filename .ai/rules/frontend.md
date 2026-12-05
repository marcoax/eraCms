---
paths:
  - resources/js/**
---

# Vue 3 Frontend

**Locations:**

- Components: `resources/js/components/website/`, `resources/js/components/admin/`
- Base components: `resources/js/components/BaseComponent/`
- Composables: `resources/js/components/composable/`
- Pinia stores: `resources/js/admin/store/`

**Components:** Composition API with `<script setup>`; under 200 lines; reusable logic
extracted into a composable; prop types and defaults always declared, emitted events
always declared; slots for flexible content. PascalCase for components, camelCase for
composables (`useProductCart`). Reference pair: any component under
`components/website/` plus its composable.

**i18n:** `{{ $t('store.cart.checkout') }}` — dotted keys, feature-first.

**Tailwind v4:** use `gap` for flex/grid spacing, never margins on children. Use the
`dark:` prefix only where the surrounding components already support dark mode. The
`tailwindcss-development` skill covers v4 utilities and deprecations.

## Convert touched Vue logic to script setup
When adding or changing logic in an Options API Vue component, convert that component to Composition API with <script setup> as part of the change. Preserve its props, emitted events, translations, API calls, and observable behavior. Limit conversion to components whose logic the task touches; copy-only, styling, and layout changes may retain the existing API style.
