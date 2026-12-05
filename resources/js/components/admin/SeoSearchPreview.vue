<script setup lang="ts">
import { ref, toRef } from 'vue';
import { useSeoSearchPreview, type SeoSearchPreviewProps } from './composable/useSeoSearchPreview';

/** Search result preview beside the SEO fields; the enclosing language selector owns the selected locale. */
const props = defineProps<{ preview: SeoSearchPreviewProps; locale: string }>();
const root = ref<HTMLElement | null>(null);
const { current, title, description, breadcrumb } = useSeoSearchPreview(props.preview, toRef(props, 'locale'), root);
</script>

<template>
  <section
    ref="root"
    class="flex min-w-0 flex-col gap-3 rounded-lg border border-input p-4"
    :aria-label="$t('admin.seo.preview.title')"
  >
    <h3 class="m-0 text-sm font-semibold text-foreground">
      {{ $t('admin.seo.preview.title') }}
    </h3>
    <div
      class="flex min-w-0 flex-col gap-1 break-words"
      :class="{ 'opacity-60': current.hidden }"
    >
      <p class="m-0 text-sm font-medium text-foreground">
        {{ preview.siteName }}
      </p>
      <p class="m-0 break-all text-xs text-muted-foreground">
        {{ breadcrumb }}
      </p>
      <p class="m-0 text-lg leading-snug text-primary">
        {{ title }}
      </p>
      <p class="m-0 text-sm leading-relaxed text-foreground">
        {{ description }}
      </p>
    </div>
    <p
      v-if="current.hidden"
      class="m-0 text-sm text-muted-foreground"
      role="status"
    >
      {{ $t('admin.seo.preview.hidden') }}
    </p>
  </section>
</template>
