<script setup>
import { defineAsyncComponent } from 'vue';
import { useModalViewStore } from '../../../admin/store/useModalViewStore.js';
import AdminApiTokens from '../../admin/AdminApiTokens.vue';
import BaseInput from '../BaseInput.vue';
import BaseInputColor from '../BaseInputColor.vue';
import BaseNumber from '../BaseNumber.vue';
import BaseSwitch from '../BaseSwitch.vue';
import BaseTextArea from '../BaseTextArea.vue';
import SeoInputComponent from '../SeoInputComponent.vue';
import SeoTextComponent from '../SeoTextComponent.vue';
import ModalPasswordField from './ModalPasswordField.vue';
import ModalRelationField from './ModalRelationField.vue';
import ModalTranslatableField from './ModalTranslatableField.vue';
import ModalUploadField from './ModalUploadField.vue';
import ModalWysiwygField from './ModalWysiwygField.vue';

const BaseSelect = defineAsyncComponent(() =>
  import('../BaseSelect.vue')
);
const BaseDate = defineAsyncComponent(() =>
  import('../BaseDate.vue')
);

/** One field of the quick edit modal, rendered by its config `type`. */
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

// a json field shows its object as text; what the user types is sent as text and decoded by the server
const jsonText = (value) => (value === null || value === undefined || typeof value === 'string' ? value ?? '' : JSON.stringify(value, null, 2));
</script>
<template>
  <BaseSwitch
    v-if="element.type === 'boolean'"
    v-model="modalStore.form.item[name]"
    :label="element.label"
    :required="element.required"
  />
  <!-- Submits nothing with the record: the tokens have their own endpoints. A new record has none yet: the field shows only once the modal holds an id. No label: its tab title names it. -->
  <template
    v-else-if="element.type === 'vue_component' && element.componentName === 'admin-api-tokens'"
  >
    <AdminApiTokens
      v-if="modalStore.state.open"
      :data="element.componentData"
      :owner-id="modalStore.form.item.id"
    />
  </template>
  <BaseInput
    v-else-if="element?.hidden"
    v-model="modalStore.form.item[name]"
    type="hidden"
    :required="element.required"
    :error="modalStore.form.errors?.[name]"
  />
  <ModalUploadField
    v-else-if="element.type === 'fileupload'"
    :name="name"
    :element="element"
  />
  <BaseDate
    v-else-if="element.type === 'date'"
    v-model="modalStore.form.item[name]"
    :label="element.label"
    type="text"
    :class="element.cssClass"
    :placeholder="element?.placeholder"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
  />
  <BaseNumber
    v-else-if="element.type === 'number'"
    v-model="modalStore.form.item[name]"
    :label="element.label"
    :type="element.type"
    :class="element.cssClass"
    :required="element?.required"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
  />
  <BaseInputColor
    v-else-if="element.type === 'color'"
    v-model="modalStore.form.item[name]"
    :clearable="element.clearable ?? true"
    :label="element.label"
    type="text"
    :class="element.cssClass"
    :placeholder="element?.placeholder"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
  />
  <ModalRelationField
    v-else-if="element.type === 'relation'"
    :name="name"
    :element="element"
  />
  <BaseSelect
    v-else-if="element.type === 'select'"
    v-model="modalStore.form.item[name]"
    :label="element.label"
    :options="element?.options"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
  />
  <BaseTextArea
    v-else-if="element.type === 'json'"
    :model-value="jsonText(modalStore.form.item[name])"
    :label="element.label"
    rows="8"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
    @update:model-value="modalStore.form.item[name] = $event"
  />
  <ModalWysiwygField
    v-else-if="element.type === 'text' && element?.cssClass === 'wysiwyg'"
    :name="name"
    :element="element"
  />
  <BaseTextArea
    v-else-if="element.type === 'text'"
    v-model="modalStore.form.item[name]"
    :label="element.label"
    :type="element.type"
    :class="element.cssClass"
    row="12"
    :error="modalStore.form.errors?.[name]"
    :attributes="element"
  />
  <ModalPasswordField
    v-else-if="element.type === 'password'"
    :name="name"
    :element="element"
  />
  <ModalTranslatableField
    v-else-if="element.type === 'seo_string'"
    :name="name"
    :element="element"
    :field="SeoInputComponent"
    :max-chars="element.max"
  />
  <ModalTranslatableField
    v-else-if="element.type === 'seo_text'"
    :name="name"
    :element="element"
    :field="SeoTextComponent"
    :max-chars="element.max"
  />
  <ModalTranslatableField
    v-else
    :name="name"
    :element="element"
    :field="BaseInput"
  />
</template>
