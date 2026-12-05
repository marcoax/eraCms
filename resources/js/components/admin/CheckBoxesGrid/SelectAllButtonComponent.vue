<script setup lang="ts">
import DropDownItem from './DropDownItemComponent.vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '../ui/dropdown-menu';

withDefaults(defineProps<{ allSelected?: boolean }>(), { allSelected: false });
const emit = defineEmits<{ actionForParent: [status: boolean] }>();
</script>

<template>
  <div class="btn-group mb-2">
    <label class="btn btn-outline">
      <slot name="label" />
      <input
        :checked="allSelected"
        type="checkbox"
        :aria-label="$t('admin.label.select_all')"
        @change="emit('actionForParent', ($event.target as HTMLInputElement).checked)"
      >
    </label>
    <DropdownMenu>
      <DropdownMenuTrigger as-child>
        <button
          type="button"
          class="btn btn-outline dropdown-toggle dropdown-toggle-split"
          :aria-label="$t('admin.label.selection_options')"
        />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropDownItem
          :status="true"
          @action="emit('actionForParent', $event)"
        >
          {{ $t('admin.label.select_all') }}
        </DropDownItem>
        <DropDownItem
          :status="false"
          @action="emit('actionForParent', $event)"
        >
          {{ $t('admin.label.deselect_all') }}
        </DropDownItem>
      </DropdownMenuContent>
    </DropdownMenu>
  </div>
</template>
