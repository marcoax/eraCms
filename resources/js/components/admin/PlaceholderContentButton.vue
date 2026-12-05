<script setup lang="ts">
import { ref } from 'vue';
import { formFields } from '../../admin/form-fields';
import { adminRequest } from '../../admin/admin-request';
import { adminServerPath } from '../../admin/admin-globals';
import i18n from '../../admin/i18n/i18n';

/** Fills the empty required text fields of the form, in every locale, with Placeholder Content; nothing is saved. */
const props = defineProps<{
    form: { section: string; fields: string[]; sizes: string[]; defaultSize: string };
}>();

const root = ref<HTMLElement | null>(null);
const size = ref(props.form.defaultSize);
const pending = ref(false);
const message = ref('');
const fields = formFields(() => root.value?.closest('form') ?? null);

/** Empty as the server reads it: no text once tags, entities and whitespace are gone. */
function isEmpty(html: string): boolean {
    const text = new DOMParser().parseFromString(html, 'text/html').body.textContent ?? '';
    return text.trim() === '';
}

/** Writes the value only if the field is still empty, so text typed while the request ran is kept. */
function write(name: string, value: string): boolean {
    const current = fields.read(name);
    return current !== null && isEmpty(current) && fields.write(name, value);
}

async function fill(): Promise<void> {
    if (pending.value) {
        return;
    }
    fields.synchronize();
    pending.value = true;
    message.value = '';
    const result = await adminRequest<{ values: Record<string, string> }>({
        url: `${adminServerPath()}/api/services/placeholder-content`,
        method: 'POST',
        data: { section: props.form.section, size: size.value, values: Object.fromEntries(props.form.fields.map(name => [name, fields.read(name) ?? ''])) },
        notifyError: false,
    });
    pending.value = false;
    if (!result.ok) {
        message.value = result.message;
        return;
    }
    const filled = Object.entries(result.data?.values ?? {}).filter(([name, value]) => write(name, value)).length;
    message.value = filled
        ? i18n.global.t('admin.placeholder_content.filled', { count: filled })
        : i18n.global.t('admin.placeholder_content.nothing_to_fill');
}
</script>

<template>
  <div
    ref="root"
    class="mb-4 flex flex-wrap items-center gap-2"
  >
    <label
      class="sr-only"
      for="placeholder-content-size"
    >{{ $t('admin.placeholder_content.size') }}</label>
    <select
      id="placeholder-content-size"
      v-model="size"
      class="form-select w-auto"
      :disabled="pending"
    >
      <option
        v-for="option in form.sizes"
        :key="option"
        :value="option"
      >
        {{ $t(`admin.placeholder_content.sizes.${option}`) }}
      </option>
    </select>
    <button
      type="button"
      class="btn btn-outline"
      :disabled="pending"
      @click="fill"
    >
      <i
        class="fas fa-paragraph"
        aria-hidden="true"
      />
      {{ $t('admin.placeholder_content.fill') }}
    </button>
    <span
      class="text-sm text-muted-foreground"
      role="status"
    >{{ message }}</span>
  </div>
</template>
