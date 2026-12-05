<script>
export default {
  name: 'BaseForm',

};
</script>
<script setup>
import { computed } from 'vue';
import ModalMenu from './ModalMenu/ModalMenu.vue';
import ModalFormField from './ModalForm/ModalFormField.vue';
import { useModalViewStore } from '../../admin/store/useModalViewStore.js';
import { fieldsOfTab } from '../../admin/record-fields';

const emit = defineEmits(['submitForm']);

const modalStore = useModalViewStore();

function sendForm() {
  emit('submitForm');
}

// The fields of the open tab on the open record (fieldsOfTab), the same the menu counts to show a configured tab.
const visibleFields = computed(() => fieldsOfTab(
  modalStore.state.config,
  (modalStore.state.modalConfig?.tabs ?? []).map(configuredTab => configuredTab.context),
  modalStore.state.tab,
  modalStore.form.item?.id,
));

</script>
<template>
  <modal-menu />
  <form
    v-if="!modalStore.state.processing"
    id="editForm"
    class="grid grid-cols-12 gap-4"
    name="editForm"
    @submit.prevent="sendForm"
  >
    <div
      v-for="(element, name) in visibleFields"
      :key="'form_' + name"
      :class="[element?.cssClassElementModal || element?.cssClassElement || 'col-span-12']"
    >
      <ModalFormField
        :name="name"
        :element="element"
      />
    </div>
  </form>
</template>
