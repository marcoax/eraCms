<script setup lang="ts">
import { ref, watch } from 'vue';
import BaseErrorMessage from '../BaseComponent/BaseErrorMessage.vue';
import { useFilePondUpload, type UploadResponse } from '../composable/useFilePondAction';
import { FilePond, uploadTarget, type UploadContext, type UploadTargetName, type UploadTexts } from '../../admin/upload-targets';

const props = withDefaults(defineProps<{
    id: string;
    /** Endpoint of the `server` destination; the other destinations never reach the server. */
    target?: UploadTargetName;
    /**
     * `server` uploads to the target at once; `form` keeps the file in a field named `name` that leaves with the form submit;
     * `cropper` hands the chosen file over through `selected` and keeps nothing.
     */
    destination?: 'server' | 'form' | 'cropper';
    context?: UploadContext;
    texts: UploadTexts;
    /** Comma-separated MIME types FilePond lets through; empty accepts any file and leaves validation to the server. */
    accept?: string;
    /** Multipart field name the target endpoint, or the form submit, reads the file from. */
    name?: string;
    multiple?: boolean;
    disabled?: boolean;
    /** `aria-*` attributes of the field the dropzone replaces: its label names the file input, the drop text describes it. */
    inputAttributes?: Record<string, string>;
}>(), {
    target: undefined,
    destination: 'server',
    context: () => ({}),
    accept: '',
    name: 'Filedata',
    multiple: false,
    disabled: false,
    inputAttributes: () => ({}),
});

/** `busy` is true while at least one upload request is in flight. */
const emit = defineEmits<{ uploaded: [id: string, response: UploadResponse]; processed: []; busy: [busy: boolean]; selected: [file: File] }>();
const { process, errorMessage: uploadError, uploading } = useFilePondUpload({
    ...(props.target ? uploadTarget(props.target, props.context) : { url: '', fields: () => ({}), serverId: () => '' }),
    onUploaded: (id, response) => emit('uploaded', id, response),
    errorMessage: props.texts.error,
});
watch(uploading, (busy) => emit('busy', busy));

function escapeHtml(text: string): string {
    return text.replace(/[&<>"']/g, (character) => `&#${character.charCodeAt(0)};`);
}

/** FilePond takes its idle label as an HTML string. */
const dropLabel = `<span class="media-dropzone-label">
    <span class="media-dropzone-icon" aria-hidden="true"><i class="fa-solid ${props.destination === 'cropper' ? 'fa-crop-simple' : 'fa-cloud-arrow-up'}"></i></span>
    <span class="flex min-w-0 flex-col gap-0.5">
        <span class="font-medium text-foreground">${escapeHtml(props.texts.drop)} <span class="filepond--label-action">${escapeHtml(props.texts.browse)}</span></span>
        <span class="font-mono text-xs uppercase">${escapeHtml(props.texts.extensions.join(' · '))}</span>
        ${props.texts.hint ? `<span class="text-xs">${escapeHtml(props.texts.hint)}</span>` : ''}
    </span>
</span>`;

const pond = ref<{ addFiles(files: File[]): Promise<unknown>; removeFile(id: string): void } | null>(null);

/** Hands the photos picked through the phone button to FilePond, which uploads them like dropped files. */
function addPhotos(event: Event): void {
    const input = event.target as HTMLInputElement;
    pond.value?.addFiles(Array.from(input.files ?? []));
    input.value = '';
}

/**
 * FilePond names its file input after the drop text: the field label names it instead, the drop text describes it.
 * The id is on FilePond's wrapper, the input sits inside it.
 */
function labelInput(): void {
    const input = document.getElementById(props.id)?.querySelector('input[type="file"]');
    if (!input || !props.inputAttributes['aria-labelledby']) {
        return;
    }
    const dropText = input.getAttribute('aria-labelledby');
    Object.entries(props.inputAttributes).forEach(([name, value]) => input.setAttribute(name, value));
    input.setAttribute('aria-describedby', [props.inputAttributes['aria-describedby'], dropText].filter(Boolean).join(' '));
}

/** The cropper destination passes a valid file on and empties the dropzone: the cropper shows the image. */
function handOver(error: unknown, item: { id: string; file: File }): void {
    if (props.destination !== 'cropper') {
        return;
    }
    if (!error) {
        uploadError.value = '';
        emit('selected', item.file);
    }
    pond.value?.removeFile(item.id);
}

function showError(error: { main?: string; sub?: string; body?: string } | null): void {
    if (error && !uploadError.value) {
        uploadError.value = error.main || error.body || props.texts.error;
    }
}
</script>

<template>
  <div class="media-dropzone">
    <label
      v-if="texts.photo"
      class="btn btn-primary mb-3 w-full normal-case tracking-normal sm:hidden"
    >
      <i
        class="fa-solid fa-camera"
        aria-hidden="true"
      />
      {{ texts.photo }}
      <input
        type="file"
        accept="image/*"
        class="sr-only"
        :multiple="multiple"
        :disabled="disabled"
        @change="addPhotos"
      >
    </label>
    <!-- Without a revert endpoint the × on an uploaded item only clears it from the list; the stored file stays. -->
    <!-- One upload at a time: the server picks a free filename before writing, so two parallel files with the same name would overwrite each other. -->
    <FilePond
      :id="id"
      ref="pond"
      :name="name"
      :label-idle="dropLabel"
      :accepted-file-types="accept ? accept.split(',') : undefined"
      :allow-multiple="multiple"
      :max-files="multiple ? null : 1"
      :max-parallel-uploads="1"
      :store-as-file="destination === 'form'"
      :server="destination === 'server' ? { process, revert: null, fetch: null, restore: null, load: null } : null"
      :disabled="disabled"
      @init="labelInput"
      @addfile="handOver"
      @error="showError"
      @processfiles="emit('processed')"
    />
    <BaseErrorMessage
      v-if="uploadError"
      :id="`${id}-error`"
    >
      {{ uploadError }}
    </BaseErrorMessage>
  </div>
</template>
