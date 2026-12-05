<script setup>
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import BaseErrorMessage from '../BaseErrorMessage.vue';
import { localeLabel } from './localeLabel.js';

defineProps({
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

const editor = ClassicEditor;
const editorConfig = {
  toolbar: {
    items: ['heading', '|', 'outdent', 'indent', '|', 'bold', 'italic', '|', 'undo', 'redo', '|', 'numberedList', 'bulletedList'],
    shouldNotGroupWhenFull: true
  }
};
</script>
<template>
  <!-- v-show keeps every editor instance mounted while the locale changes. -->
  <div v-show="(modalStore.state.locale === modalStore.state.userLocale || !element?.translatable)">
    <label>{{ element.label }}
      <span
        v-if="element?.required"
        class="text-destructive"
      >*</span>
    </label>
    <ckeditor
      v-model="modalStore.form.item[name]"
      :editor="editor"
      :config="editorConfig"
    />
    <BaseErrorMessage
      v-if="modalStore.form.errors?.[name]"
      :id="`${name}-error`"
    >
      {{ modalStore.form.errors?.[name] }}
    </BaseErrorMessage>
  </div>
  <template
    v-for="lang in modalStore.state.locales"
    :key="name + '_' + lang"
  >
    <div v-show="(modalStore.state.locale === lang && element?.translatable)">
      <label>{{ localeLabel(element.label, lang) }}</label>
      <ckeditor
        v-model="modalStore.form.item[name + '_' + lang]"
        :editor="editor"
        :config="editorConfig"
      />
    </div>
  </template>
</template>

<style>
.ck-editor__editable {
  min-height: 150px;
}
</style>
