<template>
  <div>
    <div class="input-group">
      <input
        v-bind="$attrs"
        :id="id"
        ref="input"
        v-model.trim="message"
        type="text"
        onkeyup=""
        :readonly="readonly"
        :data-list-value="dataListValue"
        :data-list-name="dataListName"
        class="form-control"
        :name="name"
      >

      <copy-btn
        :class="btnClass"
        class="btn-gray input-group-text"
        @copy="copyInput"
      />
    </div>
  </div>
</template>
<script setup lang="ts">
import { ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import CopyBtn from './partial/CopyInputBtnComponent.vue';
import { notify, notifyError } from '../composable/useNotifier';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        name: string;
        inputText?: string;
        readonly?: boolean;
        btnClass?: string;
        id?: string;
        dataListValue?: string;
        dataListName?: string;
    }>(),
    {
        inputText: '',
        readonly: false,
        btnClass: 'input-group-text',
        id: undefined,
        dataListValue: undefined,
        dataListName: undefined,
    },
);

const { t } = useI18n();
const input = useTemplateRef<HTMLInputElement>('input');
const message = ref(props.inputText);

function copyInput(): void {
    const field = input.value as HTMLInputElement;
    field.select();
    try {
        if (document.execCommand('copy')) {
            notify(t('admin.message.copied', { text: field.value }));
        } else {
            notifyError(t('admin.message.copy_failed'));
        }
    } catch {
        notifyError(t('admin.message.copy_failed'));
    }
    window.getSelection()?.removeAllRanges();
}
</script>
