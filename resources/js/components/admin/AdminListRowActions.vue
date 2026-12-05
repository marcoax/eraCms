<script setup lang="ts">
import type { AdminListCapability, AdminListData } from '../../admin/admin-list-data';
const props = defineProps<{ row: AdminListData['rows'][number]; presentation: AdminListData['presentation']; disabled: boolean }>();
const emit = defineEmits<{ action: [action: AdminListCapability] }>();
const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
function iconClass(action: AdminListCapability): string {
    switch (props.presentation.iconSet) {
    case 'fontello': return `icon-${action.icon}`;
    case 'mi': return 'material-icons';
    case 'mdi': return `mdi mdi-${action.icon}`;
    default: return `fa-solid fa-${action.icon}`;
    }
}
</script>

<template>
  <div class="inline-flex items-center gap-0.5">
    <template
      v-for="action in row.actions"
      :key="action.key"
    >
      <form
        v-if="action.key === 'impersonate'"
        method="POST"
        :action="action.url"
        class="inline"
      >
        <input
          type="hidden"
          name="_token"
          :value="csrf"
        >
        <button
          type="submit"
          class="btn btn-outline"
          :disabled="disabled"
          :aria-label="$t('admin.list.record_action', { action: action.label, record: row.label })"
        >
          <i
            :class="iconClass(action)"
            aria-hidden="true"
          >{{ presentation.iconSet === 'mi' ? action.icon : '' }}</i>
          <template v-if="presentation.actionLabels">
            {{ action.label }}
          </template>
        </button>
      </form>
      <button
        v-else-if="action.mode === 'modal' || action.key === 'copy' || action.key === 'resend-notification' || action.key === 'delete'"
        type="button"
        class="btn"
        :class="action.key === 'delete' ? 'btn-outline-danger' : 'btn-outline'"
        :disabled="disabled"
        :aria-label="$t('admin.list.record_action', { action: action.label, record: row.label })"
        @click="emit('action', action)"
      >
        <i
          :class="iconClass(action)"
          aria-hidden="true"
        >{{ presentation.iconSet === 'mi' ? action.icon : '' }}</i>
        <template v-if="presentation.actionLabels">
          {{ action.label }}
        </template>
      </button>
      <a
        v-else-if="action.mode === 'link'"
        :href="action.url"
        class="btn btn-outline"
        :aria-label="$t('admin.list.record_action', { action: action.label, record: row.label })"
      >
        <i
          :class="iconClass(action)"
          aria-hidden="true"
        >{{ presentation.iconSet === 'mi' ? action.icon : '' }}</i>
        <template v-if="presentation.actionLabels">{{ action.label }}</template>
      </a>
    </template>
  </div>
</template>
