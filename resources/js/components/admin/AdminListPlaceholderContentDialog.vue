<script setup lang="ts">
import { ref } from 'vue';
import { adminRequest } from '../../admin/admin-request';
import { adminServerPath } from '../../admin/admin-globals';
import type { AdminListPlaceholderContent } from '../../admin/admin-list-data';
import { Dialog, DialogTrigger, DialogContent, DialogTitle, DialogClose } from './ui/dialog';

/** Saves unpublished Placeholder Content items, one request at a time, stopping at the first error. */
const props = defineProps<{ section: string; options: AdminListPlaceholderContent; disabled: boolean }>();
const emit = defineEmits<{ generated: [] }>();

const open = ref(false);
const quantity = ref(props.options.quantities[0] ?? 0);
const size = ref(props.options.defaultSize);
const pending = ref(false);
const done = ref(0);
const total = ref(0);
const error = ref('');

async function generate(): Promise<void> {
    if (pending.value) {
        return;
    }
    pending.value = true;
    error.value = '';
    done.value = 0;
    total.value = quantity.value;
    for (let item = 0; item < total.value; item++) {
        const result = await adminRequest({
            url: `${adminServerPath()}/api/services/placeholder-content/item`,
            method: 'POST',
            data: { section: props.section, size: size.value },
            notifyError: false,
        });
        if (!result.ok) {
            error.value = result.message;
            break;
        }
        done.value++;
    }
    pending.value = false;
    if (done.value > 0) {
        emit('generated');
    }
    if (!error.value) {
        open.value = false;
    }
}
</script>

<template>
  <Dialog
    v-model:open="open"
    @update:open="value => { if (value) { done = 0; total = 0; error = ''; } }"
  >
    <DialogTrigger
      type="button"
      class="btn btn-outline"
      data-role="placeholder-content"
      :disabled="disabled"
      :aria-label="$t('admin.placeholder_content.list_open')"
    >
      <i
        class="fas fa-paragraph"
        aria-hidden="true"
      />
      <span class="max-md:sr-only">{{ $t('admin.placeholder_content.list_open') }}</span>
    </DialogTrigger>
    <DialogContent
      class="top-1/2 max-w-md -translate-y-1/2"
      :aria-describedby="undefined"
      @interact-outside="event => pending && event.preventDefault()"
      @escape-key-down="event => pending && event.preventDefault()"
    >
      <div class="modal-header">
        <DialogTitle class="modal-title">
          {{ $t('admin.placeholder_content.list_title') }}
        </DialogTitle>
        <DialogClose
          type="button"
          class="btn-close size-[44px]"
          :disabled="pending"
          :aria-label="$t('admin.label.close')"
        />
      </div>
      <div class="modal-body flex flex-col gap-3">
        <p class="m-0 text-sm text-muted-foreground">
          {{ $t('admin.placeholder_content.list_intro') }}
        </p>
        <label for="placeholder-content-quantity">{{ $t('admin.placeholder_content.quantity') }}</label>
        <select
          id="placeholder-content-quantity"
          v-model.number="quantity"
          class="form-select"
          :disabled="pending"
        >
          <option
            v-for="option in options.quantities"
            :key="option"
            :value="option"
          >
            {{ option }}
          </option>
        </select>
        <label for="placeholder-content-list-size">{{ $t('admin.placeholder_content.size') }}</label>
        <select
          id="placeholder-content-list-size"
          v-model="size"
          class="form-select"
          :disabled="pending"
        >
          <option
            v-for="option in options.sizes"
            :key="option"
            :value="option"
          >
            {{ $t(`admin.placeholder_content.sizes.${option}`) }}
          </option>
        </select>
        <p
          v-if="total"
          class="m-0"
          role="status"
        >
          {{ $t('admin.placeholder_content.progress', { done, total }) }}
        </p>
        <p
          v-if="error"
          class="alert alert-danger m-0"
          role="alert"
        >
          {{ error }}
        </p>
      </div>
      <div class="modal-footer">
        <button
          type="button"
          class="btn btn-primary"
          :disabled="pending || !quantity"
          @click="generate"
        >
          {{ $t('admin.placeholder_content.generate') }}
        </button>
      </div>
    </DialogContent>
  </Dialog>
</template>
