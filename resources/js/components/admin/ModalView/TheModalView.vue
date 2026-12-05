<script>
export default {
	name: 'TheModalView',
};
</script>
<script setup>
import {computed, useId} from 'vue';
import {useModalViewStore} from '../../../admin/store/useModalViewStore';
import BaseForm from '../../BaseComponent/BaseForm.vue';
import ModalComponent from '../../BaseComponent/ModalComponent.vue';
import {useModalSave} from '../../composable/useModalSave';
import {useGalleryRefresh} from '../../composable/useGalleryRefresh';

const modalStore = useModalViewStore();

const props = defineProps({
	config: {
		type: Object,
		required: true
	},
  modalConfig: {
    type: Object,
    required: true
  },
  relationModelId: {
    type: Number,
    default: null
  },
  size:{
    type: String,
    required: false,
    default: "modal-md"
  },
  // List-owned completion replaces the legacy reload/media behavior after a successful save.
  onSaved: {
    type: Function,
    default: null
  },
  reloadPage: {
    type: Boolean,
    required: false,
    default: true
  },
  // The record whose Attached Media the modal edits, on that record's page: the record's section authorizes them.
  attachedToRecord: {
    type: [Number, String],
    required: false,
    default: ''
  },
  // The name the buttons opening this modal pass; without one the modal is the page's.
  name: {
    type: String,
    required: false,
    default: ''
  },
  // A standby modal leaves the page modal in place and opens only for the buttons naming it.
  standby: {
    type: Boolean,
    required: false,
    default: false
  }
});
const modalName = props.name || useId();
const isActive = computed(() => modalStore.state.owner === modalName);
const {galleryToRetry, refresh} = useGalleryRefresh(modalName);
const {saved, submit} = useModalSave(modalName, {
  get closesOnSave() { return !!props.onSaved; },
  afterSave() {
    if (props.onSaved) return props.onSaved();
    if (props.reloadPage) return window.location.reload();
    if (props.attachedToRecord) return refresh(modalStore.form.item.collection_name);
  }
});

const configure = () => {
	modalStore.state.title = props.modalConfig?.title;
	modalStore.state.config = props.config;
	modalStore.state.model = props.modalConfig?.model;
	modalStore.state.section = props.modalConfig?.section ?? '';
	modalStore.state.attachedToRecord = props.attachedToRecord;
  modalStore.state.relationModelId = props.relationModelId;
  modalStore.state.modalConfig = props.modalConfig;
};

modalStore.registerModal(modalName, configure, props.standby);
</script>
<template>
  <ModalComponent
    :show="modalStore.state.open && isActive"
    :size="props.size"
    :fullscreen="props.modalConfig?.modal?.fullscreen"
    @close="modalStore.state.open=false"
  >
    <template #modal-header>
      {{ modalStore.modalTitle }}
    </template>
    <template #modal-body>
      <div
        v-if="isActive && galleryToRetry"
        class="alert alert-danger"
        role="alert"
      >
        {{ $t('admin.message.gallery_refresh_failed_after_save') }}
        <button
          type="button"
          class="btn btn-outline"
          :disabled="modalStore.state.processing"
          @click="refresh(galleryToRetry)"
        >
          {{ $t('admin.label.retry_gallery_refresh') }}
        </button>
      </div>
      <BaseForm
        v-if="isActive && !saved"
        @submit-form="submit"
      />
    </template>
    <template #modal-footer>
      <div class="flex justify-end gap-2">
        <button
          type="button"
          class="btn btn-outline max-md:h-[48px] max-md:flex-1"
          @click="modalStore.state.open = false"
        >
          {{ $t('admin.label.cancel') }}
        </button>
        <button
          type="submit"
          form="editForm"
          class="btn btn-primary h-[38px] gap-2 px-[18px] font-medium tracking-normal normal-case max-md:h-[48px] max-md:flex-1"
          :disabled="modalStore.state.processing"
        >
          {{ $t('admin.label.save') }}
        </button>
      </div>
    </template>
  </ModalComponent>
</template>
