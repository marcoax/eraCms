<template>
  <div class="col-12 col-sm-6">
    <p>{{ label }}</p>
    <div class="btn-group">
      <button
        type="button"
        class="btn btn-default "
        :class="{ active: content }"
        @click="toggle(1)"
      >
        {{ labelYes }}
      </button>
      <button
        type="button"
        class="btn btn-default"
        :class="{ active: !content }"
        @click="toggle(0)"
      >
        {{ labelNo }}
      </button>
    </div>
    <input
      class="form-control"
      :type="type"
      :value="content"
      :placeholder="placeholder"
      @input="emit('update:content', isEnabled)"
    >
  </div>
</template>
<script setup>
import { ref } from 'vue';

const props = defineProps({
    labelYes: { type: String, default: 'YES' },
    labelNo: { type: String, default: 'NO' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    cssInput: { type: String, default: '' },
    content: { type: Number, default: null },
    type: { type: String, default: 'text' },
});
const emit = defineEmits(['update:content']);
const isEnabled = ref(props.content);

function toggle(value) {
    isEnabled.value = value;
    emit('update:content', value);
}
</script>
