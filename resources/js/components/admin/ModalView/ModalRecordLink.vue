<script setup>
import {useModalViewStore} from '../../../admin/store/useModalViewStore';

/** A link that opens its record in a quick edit modal; its href stays the record's page. */
const modalStore = useModalViewStore();
const props = defineProps({
  itemId: {
    type: [Number, String],
    required: true
  },
  // The name of the modal to open the record in, the page modal by default.
  modal: {
    type: String,
    default: ''
  }
});
const openRecord = () => modalStore.openRecord('edit', props.itemId, props.modal);
</script>

<template>
  <a @click.prevent="openRecord"><slot /></a>
</template>
