<script setup lang="ts">
/** Warns, above the SEO fields, that the selected locale's content still holds Placeholder Content. */
defineProps<{
    /** The locale selected in the SEO section. */
    locale: string;
    /** Locales whose saved sources hold Placeholder Content. */
    placeholderLocales: string[];
}>();
</script>

<template>
  <p
    v-if="placeholderLocales.includes(locale)"
    class="alert alert-warning m-0"
    role="status"
  >
    {{ $t('admin.seo_suggestion.placeholder_notice') }}
  </p>
</template>
