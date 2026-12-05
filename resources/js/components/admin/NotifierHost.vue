<script setup lang="ts">
import { computed } from 'vue';
import { AlertDialog, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogTitle } from './ui/alert-dialog';
import { AppToaster } from './ui/sonner';

export interface NotifierDialog {
  open: boolean;
  title: string;
  html: string;
  text: string;
  type: string | null;
  confirmLabel: string;
  cancelLabel: string | null;
  destructive: boolean;
}

const props = defineProps<{ dialog: NotifierDialog }>();
const emit = defineEmits<{ settle: [isConfirmed: boolean] }>();

const icons: Record<string, string> = {
  success: 'fa-solid fa-circle-check text-success',
  error: 'fa-solid fa-circle-xmark text-destructive',
  warning: 'fa-solid fa-triangle-exclamation text-warning',
  info: 'fa-solid fa-circle-info text-info',
};
const icon = computed(() => (props.dialog.type ? icons[props.dialog.type] : undefined));
/** Red only for a destructive confirmation; closing an alert is a neutral action, whatever the alert type. */
const confirmClass = computed(() => {
  if (props.dialog.destructive) {
    return 'btn btn-danger';
  }
  return props.dialog.cancelLabel ? 'btn btn-primary' : 'btn btn-outline';
});
</script>

<template>
  <AppToaster />
  <AlertDialog
    :open="dialog.open"
    @update:open="(open: boolean) => !open && emit('settle', false)"
  >
    <AlertDialogContent>
      <i
        v-if="icon"
        :class="[icon, 'text-center text-4xl']"
        aria-hidden="true"
      />
      <AlertDialogTitle
        :class="dialog.title ? 'm-0 text-center text-xl' : 'sr-only'"
      >
        {{ dialog.title || dialog.text }}
      </AlertDialogTitle>
      <AlertDialogDescription as-child>
        <div class="text-center">
          <template v-if="dialog.text">
            {{ dialog.text }}
          </template>
          <span
            v-else
            v-html="dialog.html"
          />
        </div>
      </AlertDialogDescription>
      <div class="flex flex-wrap justify-center gap-2">
        <!-- Not AlertDialogAction: its own close would reach `update:open` and settle as dismissed before this click. -->
        <button
          type="button"
          :class="[confirmClass, 'notifier-action']"
          @click="emit('settle', true)"
        >
          {{ dialog.confirmLabel }}
        </button>
        <AlertDialogCancel
          v-if="dialog.cancelLabel"
          class="btn btn-secondary notifier-action"
        >
          {{ dialog.cancelLabel }}
        </AlertDialogCancel>
      </div>
    </AlertDialogContent>
  </AlertDialog>
</template>

<style scoped>
.notifier-action {
  min-width: 80px;
  min-height: 44px;
  height: auto;
  padding: 0.625rem 1.5rem;
  border-radius: 4px;
  font-size: 1rem;
  font-weight: 500;
  line-height: 1.5;
  letter-spacing: normal;
  text-transform: none;
}
</style>
