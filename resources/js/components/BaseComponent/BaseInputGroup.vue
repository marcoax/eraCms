
<script>
export default {
	inheritAttrs: false,
};
</script>
<script setup>
import UniqueID from '../../features/UniqueID.js';
import SetupFormComponent  from '../../features/SetupFormComponent.js';
const props = defineProps({
	label: {
		type: String,
		default: ''
	},
	required: {
		type: [Number,Boolean],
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
	prepend: {
		type: String,
		default: ''
	},
	append: {
		type: String,
		default: ''
	}
});
const emit = defineEmits(['update:modelValue']);
const { updateValue } = SetupFormComponent(props,emit );
const uuid = UniqueID().getID();
</script>
<template>
  <label
    v-if="label"
    class="form-label"
    :for="uuid"
  >
    {{ label }} <span v-if="required">*</span>
  </label>
  <div class="input-group">
    <span
      v-if="prepend"
      class="input-group-text"
    >
      <i
        :class="prepend"
        aria-hidden="true"
      />
    </span>
    <input
      v-bind="{ onInput: updateValue,
                ...$attrs}"
      :id="uuid"
      class="form-control"
      :value="modelValue"
      :placeholder="$attrs.placeholder??label"
      :aria-describedby="error ? `${uuid}-error` : null"
      :aria-invalid="error ? true : false"
      :class="{ error }"
      autocomplete="off"
    >

    <span
      v-if="append"
      class="input-group-text"
    >
      <i
        :class="append"
        aria-hidden="true"
      />
    </span>
  </div>
  {{ $attrs?.attributes?.extraMgs }}
</template>
