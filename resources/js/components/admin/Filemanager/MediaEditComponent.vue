<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import Loader from '../../BaseComponent/LoaderComponent.vue';
import BaseErrorMessage from '../../BaseComponent/BaseErrorMessage.vue';
import { useMediaMetadata } from '../repository/Filemanager.js';
import { mountLocaleTabs } from '../../../admin/locale-tabs';
import { mountAdminTooltips } from '../../../admin/tooltips';

const props = defineProps({
    mediaId: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['saved', 'busy']);
const modalEditComponent = ref(null);
const locale = ref();
const { isLoading, isSaving, formContent, saveError, saveMediaData } = useMediaMetadata(props, emit);
let dispose = null;

watch([formContent, isLoading], ([, loading]) => {
    dispose?.();
    dispose = null;
    if (!loading && modalEditComponent.value) {
        const language = mountLocaleTabs(modalEditComponent.value, locale);
        const tooltips = mountAdminTooltips(modalEditComponent.value);
        dispose = () => { tooltips(); language(); };
    }
}, { flush: 'post' });

watch([isSaving, () => props.disabled, formContent, isLoading], () => {
    modalEditComponent.value?.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(button => {
        if (isSaving.value || props.disabled) button.setAttribute('aria-disabled', 'true');
        else button.removeAttribute('aria-disabled');
    });
}, { flush: 'post' });

onBeforeUnmount(() => dispose?.());
</script>

<template>
  <div
    id="sidebar-content"
    ref="modalEditComponent"
    class="filemanager-metadata min-w-0"
    :aria-busy="isSaving"
  >
    <loader v-if="isLoading" />
    <template v-else>
      <base-error-message
        v-if="saveError"
        id="filemanager-edit-error"
      >
        {{ saveError }}
      </base-error-message>
      <div
        @submit.prevent="saveMediaData($event.target)"
        v-html="formContent"
      />
    </template>
  </div>
</template>
