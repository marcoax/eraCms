<template>
  <AdminTooltip :text="$t('admin.label.new')">
    <a
      class="btn btn-primary btn-new"
      target="_new"
      href="#"
      :aria-label="$t('admin.label.new')"
      data-role="create-item"
      @click.prevent="modalStore.openModal('create')"
    ><i class="fa-solid fa-plus" /><span class="max-md:sr-only">{{ $t('admin.label.new') }}</span></a>
  </AdminTooltip>
</template>
<script setup>
import {useModalViewStore} from '../../../admin/store/useModalViewStore';
import AdminTooltip from '../AdminTooltip.vue';
const modalStore = useModalViewStore();
</script>
