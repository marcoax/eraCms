<script>
// use normal <script> to declare options
export default {
  inheritAttrs: false
};
</script>
<script setup>
import {nextTick, ref, useAttrs, watch} from 'vue';
import UniqueID from '../../features/UniqueID.js';
import BaseErrorMessage from './BaseErrorMessage.vue';
import BaseInputLabel from './BaseInputLabel.vue';
import BaseExtraMsg from "./BaseExtraMsg.vue";
import SeoCharsCounter from './SeoCharsCounter.vue';
import useCharsCounter from '../composable/useCharsCounter.js';
import ClearInputBtnComponent from '../admin/partial/ClearInputBtnComponent.vue';

const props = defineProps({
  label: {
    type: String,
    default: ''
  },
  required: {
    type: [Number, Boolean],
    default: 0
  },
  error: {
    type: String,
    default: ''
  },
  modelValue: {
    type: [String, Number],
    default: ''
  },
  attributes: {
    type: Object,
    default: () => ({})
  },
  maxChars: {
    type: [Number],
    default: 65
  }
});
const emit = defineEmits(['update:modelValue']);
// Local copy so the counter also works where no parent binds v-model (Blade edit page).
const inputValue = ref(props.modelValue);
watch(() => props.modelValue, value => { inputValue.value = value; });
const {charCount, level, fill} = useCharsCounter(inputValue, props.maxChars);

function updateValue(event) {
  inputValue.value = event.target.value;
  emit('update:modelValue', inputValue.value);
}

const control = ref(null);

async function clearInput() {
  inputValue.value = '';
  emit('update:modelValue', null);
  await nextTick();
  control.value?.dispatchEvent(new Event('change', { bubbles: true }));
}
const uuid = UniqueID().getID();
// The Blade edit page names the input after the field label; the modal form labels it itself.
const attrs = useAttrs();
const inputId = attrs.id ?? uuid;
</script>
<template>
  <div class="col-auto">
    <BaseInputLabel
      :label="label"
      :required="required"
      :for="inputId"
      :tips="attributes?.hint"
    />
    <div class="input-group">
      <input
        v-bind="{ onInput: updateValue,
                  ...$attrs}"
        :id="inputId"
        ref="control"
        class="form-control"
        :value="inputValue"
        :placeholder="$attrs.placeholder??label"
        :aria-describedby="[attrs['aria-describedby'], `${uuid}-hint`, error ? `${uuid}-error` : ''].filter(Boolean).join(' ')"
        :aria-invalid="!!error"
        :class="{ error }"
        autocomplete="off"
      >
      <ClearInputBtnComponent
        class="input-group-text"
        @reset="clearInput"
      />
    </div>
    <SeoCharsCounter
      :count="charCount"
      :max="maxChars"
      :level="level"
      :fill="fill"
      :hint="$t('admin.seo.title_hint')"
      :hint-id="`${uuid}-hint`"
    />
    <BaseExtraMsg :label="attributes?.extraMsg" />
    <BaseErrorMessage
      v-if="error"
      :id="`${uuid}-error`"
    >
      {{ error }}
    </BaseErrorMessage>
  </div>
</template>
