<template>
  <div>
    <div class="input-group mb-3">
      <input
        v-bind="$attrs"
        v-model="message"
        type="text"
        onkeyup=""
        class="form-control"
        :name="name"
      >
      <clear-btn
        class="input-group-text"
        @reset="message = ''"
      />
    </div>
  </div>
</template>
<script setup lang="ts">
import { ref } from 'vue';
import ClearBtn from './partial/ClearInputBtnComponent.vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<{ name: string; inputText?: string }>(), { inputText: '' });

const message = ref(props.inputText);
</script>
