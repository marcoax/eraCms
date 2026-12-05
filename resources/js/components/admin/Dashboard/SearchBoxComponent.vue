<template>
  <label class="flex h-[44px] items-center gap-[10px] rounded-[10px] border bg-card px-[14px] text-muted-foreground focus-within:outline-2 focus-within:outline-ring md:h-[38px] md:w-[340px] any-pointer-coarse:h-[44px] md:rounded-md md:bg-background md:px-[12px]">
    <i
      class="fas fa-search text-[13px]"
      aria-hidden="true"
    />
    <span class="sr-only">{{ $t('admin.dashboard.filter_message') }}</span>
    <input
      v-model="searchText"
      type="search"
      name="searchText"
      autocomplete="off"
      class="min-w-0 flex-1 border-0 bg-transparent text-foreground outline-none"
      :placeholder="$t('admin.dashboard.filter_message')"
    >
  </label>
  <div
    role="group"
    :aria-label="$t('admin.dashboard.filter_by_section')"
    class="-mx-[16px] flex gap-[8px] overflow-x-auto px-[16px] [scrollbar-width:none] md:mx-0 md:gap-[4px] md:rounded-[10px] md:border md:bg-card md:p-[3px]"
  >
    <button
      v-for="chip in chips"
      :key="chip.value"
      type="button"
      class="h-[44px] shrink-0 cursor-pointer rounded-full border px-[16px] text-[13.5px] font-medium whitespace-nowrap capitalize focus-visible:outline-2 focus-visible:outline-ring md:h-auto md:rounded-[7px] md:border-0 md:px-[14px] md:py-[6px] md:text-[13px] any-pointer-coarse:h-[44px]"
      :class="section === chip.value ? 'bg-accent text-primary' : 'bg-card text-muted-foreground hover:text-foreground'"
      :aria-pressed="section === chip.value"
      @click="section = chip.value"
    >
      {{ chip.label }}
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
	sections: {
		type: Array,
		default: () => []
	}
});

const section = defineModel('section', { type: String, default: '' });
const searchText = defineModel('searchText', { type: String, default: '' });

const { t } = useI18n();

const chips = computed(() => [
	{ value: '', label: t('admin.dashboard.all') },
	...props.sections
]);
</script>
