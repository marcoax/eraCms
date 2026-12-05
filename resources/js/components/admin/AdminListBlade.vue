<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue';
import { cleanupAdminFields, enhanceAdminFields, reportUnsupportedAdminFragmentSyntax } from '../../admin/admin-fields';
import { initListActions } from '../../admin/list-actions';

const props = defineProps<{ html: string }>();
const fragment = useTemplateRef<HTMLElement>('fragment');
let controller: AbortController | undefined;

function cleanup(): void {
    controller?.abort();
    if (fragment.value) {
        cleanupAdminFields(fragment.value);
    }
}

/** Only server-rendered Blade crosses this boundary; its text is never a Vue template. */
function renderFragment(): void {
    const root = fragment.value;
    if (!root) {
        return;
    }
    cleanup();
    root.innerHTML = props.html;
    reportUnsupportedAdminFragmentSyntax(root);
    controller = new AbortController();
    initListActions(controller.signal, root);
    enhanceAdminFields(root);
}

onMounted(renderFragment);
watch(() => props.html, renderFragment);
onBeforeUnmount(cleanup);
</script>

<template>
  <div
    ref="fragment"
    data-admin-list-extension
  />
</template>
