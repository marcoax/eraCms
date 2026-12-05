<script setup>
import {useModalViewStore} from '../../../admin/store/useModalViewStore';
import AdminTooltip from '../AdminTooltip.vue';

const modalStore = useModalViewStore();
const props = defineProps({
  itemId: {
    type: String,
    required: true
  },
  icon: {
    type: String,
    default: 'fa-file-pen'
  }
});
const getData = () => modalStore.openRecord('edit', props.itemId);
</script>

<template>
  <AdminTooltip :text="$t('admin.label.edit')">
    <a
      target="_new"
      href="#"
      :aria-label="$t('admin.label.edit')"
      data-role="create-item"
      @click.prevent="getData"
    ><i
      class="fa-solid"
      :class="icon"
    /></a>
  </AdminTooltip>
</template>
