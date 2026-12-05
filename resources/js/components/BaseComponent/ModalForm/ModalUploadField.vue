<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import { confirmAdminAction } from '../../../admin/admin-request';
import AdminFileUpload from '../../admin/AdminFileUpload.vue';
import AdminImagePreview from '../../admin/AdminImagePreview.vue';
import AdminTooltip from '../../admin/AdminTooltip.vue';
import BaseErrorMessage from '../BaseErrorMessage.vue';
import BaseInputLabel from '../BaseInputLabel.vue';

const props = defineProps({
  name: {
    type: String,
    required: true
  },
  element: {
    type: Object,
    required: true
  }
});

const modalStore = useModalViewStore();
const { t } = useI18n();
const filename = computed(() => modalStore.form.item[props.name]);
const fileUrl = computed(() => modalStore.form.uploadedFileUrls[filename.value] ?? `${props.element.media_url}/${filename.value}`);
const isImage = computed(() => props.element.mediaType === 'Img');
const recordId = computed(() => String(modalStore.form.item.id ?? ''));

function handleFileUploaded(uploadedFilename, response) {
  modalStore.form.item[props.name] = uploadedFilename;
  delete modalStore.form.errors[props.name];
  if (typeof response?.data?.url === 'string') {
    modalStore.form.uploadedFileUrls[uploadedFilename] = response.data.url;
  }
}

// Clears only the form value; the stored file goes when the form is saved.
async function clearFile() {
  if (await confirmAdminAction({ title: t('admin.dialog.delete_image'), destructive: true })) {
    modalStore.form.item[props.name] = '';
  }
}
</script>
<template>
  <BaseInputLabel
    :label="element.label"
    :required="element.required"
  />
  <!-- Same card as the edit page upload fields (components/admin/form/media-field + saved-file). -->
  <div class="media-field">
    <AdminFileUpload
      :id="`modal_upload_${name}`"
      target="modal"
      :context="{ model: modalStore.state?.model, key: name, section: modalStore.state?.section, recordId }"
      :texts="element.uploadTexts"
      :accept="element.accept"
      name="filePond"
      @uploaded="handleFileUploaded"
    />
    <div
      v-if="filename"
      class="media-field-saved"
    >
      <AdminImagePreview
        v-if="isImage"
        :src="fileUrl"
        :thumbnail="fileUrl"
        :title="filename"
        :label="t('admin.label.view')"
        :close-label="t('admin.label.close')"
      />
      <span
        v-else
        class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-accent text-primary"
        aria-hidden="true"
      >
        <i class="fa-solid fa-file-lines" />
      </span>
      <div class="min-w-0 flex-1 truncate font-medium">
        {{ filename }}
      </div>
      <div class="media-actions">
        <AdminImagePreview
          v-if="isImage"
          :src="fileUrl"
          :title="filename"
          :label="t('admin.label.view')"
          :close-label="t('admin.label.close')"
        />
        <a
          v-else
          target="_blank"
          :href="fileUrl"
          :aria-label="t('admin.label.view')"
        >
          <i class="fa-solid fa-eye" />
        </a>
        <AdminTooltip :text="t('admin.message.delete_item')">
          <button
            type="button"
            :aria-label="t('admin.message.delete_item')"
            data-clear-file
            @click="clearFile"
          >
            <i class="fa-solid fa-trash" />
          </button>
        </AdminTooltip>
      </div>
    </div>
  </div>
  <BaseErrorMessage
    v-if="modalStore.form.errors?.[name]"
    :id="`modal_upload_${name}-validation-error`"
  >
    {{ modalStore.form.errors[name] }}
  </BaseErrorMessage>
</template>
