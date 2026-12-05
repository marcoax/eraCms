<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { AdminListData } from '../../admin/admin-list-data';
import { useModalViewStore } from '../../admin/store/useModalViewStore';
import AdminListPlaceholderContentDialog from './AdminListPlaceholderContentDialog.vue';
import { DropdownMenu, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem } from './ui/dropdown-menu';

const props = defineProps<{ data: AdminListData; disabled: boolean }>();
defineEmits<{ placeholderContentGenerated: [] }>();
const modalStore = useModalViewStore();
const open = ref(false);
const exports = computed(() => props.data.actions.filter(action => action.key.startsWith('export-')));
const creation = computed(() => props.data.actions.filter(action => action.key === 'create' || action.key === 'create-modal'));
watch(() => props.disabled, disabled => { if (disabled) { open.value = false; } });
function iconClass(icon: string): string {
    switch (props.data.presentation.iconSet) {
    case 'fontello': return `icon-${icon}`;
    case 'mi': return 'material-icons';
    case 'mdi': return `mdi mdi-${icon}`;
    default: return `fa-solid fa-${icon}`;
    }
}
</script>

<template>
  <div class="actions ml-auto flex shrink-0 items-center gap-2">
    <AdminListPlaceholderContentDialog
      v-if="data.placeholderContent"
      :section="data.section.key"
      :options="data.placeholderContent"
      :disabled="disabled"
      @generated="$emit('placeholderContentGenerated')"
    />
    <div
      v-if="exports.length"
      class="btn-group"
    >
      <DropdownMenu v-model:open="open">
        <DropdownMenuTrigger as-child>
          <button
            type="button"
            class="btn btn-outline dropdown-toggle"
            data-role="export-item"
            :disabled="disabled"
            :aria-label="$t('admin.label.export')"
          >
            <i
              :class="iconClass('file-excel')"
              aria-hidden="true"
            >{{ data.presentation.iconSet === 'mi' ? 'file-excel' : '' }}</i>
            <span class="max-md:sr-only">{{ $t('admin.label.export') }}</span>
          </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem
            v-for="action in exports"
            :key="action.key"
            as-child
            :disabled="disabled"
          >
            <a
              :href="action.url"
              @click="disabled && $event.preventDefault()"
            >{{ action.label }}</a>
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
    <template
      v-for="action in creation"
      :key="action.key"
    >
      <button
        v-if="action.mode === 'modal'"
        type="button"
        class="btn btn-primary btn-new"
        data-role="create-item"
        :disabled="disabled"
        :aria-label="action.label"
        @click="modalStore.openModal('create')"
      >
        <i
          :class="iconClass('plus')"
          aria-hidden="true"
        >{{ data.presentation.iconSet === 'mi' ? 'plus' : '' }}</i>
        <span class="max-md:sr-only">{{ action.label }}</span>
      </button>
      <a
        v-else
        :href="action.url"
        class="btn btn-primary btn-new"
        data-role="create-item"
        :aria-label="action.label"
      >
        <i
          :class="iconClass('plus')"
          aria-hidden="true"
        >{{ data.presentation.iconSet === 'mi' ? 'plus' : '' }}</i>
        <span class="max-md:sr-only">{{ action.label }}</span>
      </a>
    </template>
  </div>
</template>
