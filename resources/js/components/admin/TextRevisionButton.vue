<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { formFields } from '../../admin/form-fields';
import { adminRequest } from '../../admin/admin-request';
import { adminServerPath } from '../../admin/admin-globals';
import { Dialog, DialogTrigger, DialogContent, DialogTitle, DialogClose } from './ui/dialog';

/**
 * Proposes a revision of one filled text field, plain or wysiwyg; the field changes only when the operator accepts, and nothing is saved.
 * A wysiwyg needs text besides its markup, and its original and proposal are shown formatted.
 */
const props = withDefaults(defineProps<{ section: string; field: string; maxLength: number; modes: string[]; html?: boolean }>(), { html: false });

const root = ref<HTMLElement | null>(null);
const form = (): HTMLFormElement | null => root.value?.closest('form') ?? null;
const fields = formFields(form);
const filled = ref(false);
const open = ref(false);
const mode = ref(props.modes[0] ?? '');
const original = ref('');
const proposal = ref('');
const error = ref('');
const pending = ref(false);
const formatted = 'rounded-md border border-input p-3 text-sm wrap-break-word [&_a]:text-primary [&_a]:underline [&_img]:h-auto [&_img]:max-w-full [&_li]:my-0.5 [&_ol]:my-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:my-2 [&_p:first-child]:mt-0 [&_p:last-child]:mb-0 [&_ul]:my-2 [&_ul]:list-disc [&_ul]:pl-5';

function textOf(value: string): string {
    return props.html ? new DOMParser().parseFromString(value, 'text/html').body.textContent ?? '' : value;
}

function refresh(): void {
    filled.value = textOf(fields.read(props.field) ?? '').trim() !== '';
}

// A wysiwyg notifies its edits with admin-editor-input (cms.js), not input.
const events = ['input', 'admin-editor-input'];
onMounted(() => {
    events.forEach(name => form()?.addEventListener(name, refresh));
    refresh();
});
onBeforeUnmount(() => events.forEach(name => form()?.removeEventListener(name, refresh)));

function reset(isOpen: boolean): void {
    if (isOpen) {
        original.value = fields.read(props.field) ?? '';
        proposal.value = '';
        error.value = '';
    }
}

async function revise(): Promise<void> {
    if (pending.value) {
        return;
    }
    pending.value = true;
    proposal.value = '';
    error.value = '';
    const result = await adminRequest<{ proposal: string }>({
        url: `${adminServerPath()}/api/services/text-revision`,
        method: 'POST',
        data: { section: props.section, field: props.field, mode: mode.value, text: original.value },
        notifyError: false,
    });
    pending.value = false;
    if (!result.ok || !result.data) {
        error.value = result.message;
        return;
    }
    proposal.value = result.data.proposal;
}

function accept(): void {
    fields.write(props.field, proposal.value);
    open.value = false;
}
</script>

<template>
  <div
    ref="root"
    class="flex justify-end"
  >
    <Dialog
      v-if="filled"
      v-model:open="open"
      @update:open="reset"
    >
      <DialogTrigger
        type="button"
        class="btn btn-outline btn-sm"
        data-role="text-revision"
      >
        <i
          class="fas fa-spell-check"
          aria-hidden="true"
        />
        {{ $t('admin.text_revision.open') }}
      </DialogTrigger>
      <DialogContent
        class="top-1/2 max-h-[calc(100dvh-2rem)] max-w-3xl -translate-y-1/2 overflow-y-auto"
        :aria-describedby="undefined"
        @interact-outside="event => pending && event.preventDefault()"
        @escape-key-down="event => pending && event.preventDefault()"
      >
        <div class="modal-header">
          <DialogTitle class="modal-title">
            {{ $t('admin.text_revision.title') }}
          </DialogTitle>
          <DialogClose
            type="button"
            class="btn-close size-[44px]"
            :disabled="pending"
            :aria-label="$t('admin.label.close')"
          />
        </div>
        <div class="modal-body flex flex-col gap-4">
          <p class="m-0 text-sm text-muted-foreground">
            {{ $t('admin.text_revision.intro') }}
          </p>
          <fieldset
            class="m-0 flex flex-wrap items-center gap-2 border-0 p-0"
            :disabled="pending"
          >
            <legend class="sr-only">
              {{ $t('admin.text_revision.mode') }}
            </legend>
            <label
              v-for="option in modes"
              :key="option"
              class="chip chip-soft"
            >
              <input
                v-model="mode"
                type="radio"
                class="sr-only"
                :name="`text-revision-mode-${field}`"
                :value="option"
              >
              {{ $t(`admin.text_revision.modes.${option}`) }}
            </label>
            <button
              type="button"
              class="btn btn-primary"
              :disabled="pending"
              @click="revise"
            >
              {{ $t(proposal ? 'admin.text_revision.revise_again' : 'admin.text_revision.revise') }}
            </button>
          </fieldset>
          <p class="m-0 text-sm text-muted-foreground">
            {{ $t(`admin.text_revision.mode_hints.${mode}`) }}
          </p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <section class="flex min-w-0 flex-col gap-1">
              <h3 class="m-0 text-sm font-semibold text-foreground">
                {{ $t('admin.text_revision.original') }}
              </h3>
              <!-- eslint-disable vue/no-v-html -- the editor's own markup, as the editor already renders it -->
              <div
                v-if="html"
                :class="[formatted, 'bg-muted']"
                data-role="text-revision-original"
                v-html="original"
              />
              <!-- eslint-enable vue/no-v-html -->
              <p
                v-else
                class="m-0 rounded-md border border-input bg-muted p-3 text-sm wrap-break-word whitespace-pre-wrap"
                data-role="text-revision-original"
              >
                {{ original }}
              </p>
            </section>
            <section class="flex min-w-0 flex-col gap-1">
              <h3 class="m-0 text-sm font-semibold text-foreground">
                {{ $t('admin.text_revision.proposal') }}
              </h3>
              <!-- eslint-disable vue/no-v-html -- restricted by the server to the tags and attributes of the original -->
              <div
                v-if="html && proposal && !pending"
                :class="[formatted, 'min-h-11 bg-card']"
                data-role="text-revision-proposal"
                role="status"
                v-html="proposal"
              />
              <!-- eslint-enable vue/no-v-html -->
              <p
                v-else
                class="m-0 min-h-11 rounded-md border border-input bg-card p-3 text-sm wrap-break-word whitespace-pre-wrap"
                data-role="text-revision-proposal"
                role="status"
              >
                {{ pending ? $t('admin.text_revision.pending') : proposal }}
              </p>
            </section>
          </div>
          <p
            v-if="error"
            class="alert alert-danger m-0"
            role="alert"
          >
            {{ error }}
          </p>
        </div>
        <div class="modal-footer flex flex-wrap justify-end gap-2">
          <DialogClose
            type="button"
            class="btn btn-outline"
            :disabled="pending"
          >
            {{ $t('admin.text_revision.discard') }}
          </DialogClose>
          <button
            type="button"
            class="btn btn-primary"
            :disabled="pending || !proposal"
            @click="accept"
          >
            {{ $t('admin.text_revision.accept') }}
          </button>
        </div>
      </DialogContent>
    </Dialog>
  </div>
</template>
