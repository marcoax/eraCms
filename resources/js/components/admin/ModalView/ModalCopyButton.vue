
<script setup>
import {useModalViewStore} from '../../../admin/store/useModalViewStore';
import AdminTooltip from '../AdminTooltip.vue';
const modalStore = useModalViewStore();
const props = defineProps({
	itemId:{
		type:String,
		required:true
	}
});
const getData = () => modalStore.openRecord('copy', props.itemId);
</script>

<template>
  <AdminTooltip :text="$t('admin.label.copy')">
    <a
      type="copy"
      class="btn btn-outline"
      target="_new"
      href="#"
      :aria-label="$t('admin.label.copy')"
      data-role="create-item"
      @click.prevent="getData"
    ><i class="fa-solid fa-copy" /></a>
  </AdminTooltip>
</template>
