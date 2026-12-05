<template>
  <div class="input-group mb-3">
    <input
      v-bind="$attrs"
      v-model="message"
      type="text"
      onkeyup=""
      class="form-control"
      :name="name"
    >

    <AdminTooltip
      :text="label"
      side="left"
    >
      <button
        type="button"
        class="input-group-text"
        :aria-label="label"
        @click="updateInput"
      >
        <i class="fas fa-cogs" />
      </button>
    </AdminTooltip>
    <clear-btn
      class="input-group-text"
      @reset="message = ''"
    />
  </div>
</template>
<script setup lang="ts">
import { ref } from 'vue';
import { adminRequest } from '../../admin/admin-request';
import { adminServerPath, currentSection } from '../../admin/admin-globals';
import ClearBtn from './partial/ClearInputBtnComponent.vue';
import AdminTooltip from './AdminTooltip.vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<{ name: string; inputText?: string; data?: { label?: string } }>(), {
    inputText: '',
    data: () => ({}),
});

const message = ref(props.inputText);
const label = props.data.label ?? 'Genera';

async function updateInput(): Promise<void> {
    const result = await adminRequest<string>({
        url: `${adminServerPath()}/api/services/generator`,
        method: 'POST',
        data: {
            section: currentSection(),
            field: props.name,
            value: message.value,
        },
    });
    if (result.ok) {
        message.value = result.data ?? '';
    }
}
</script>
