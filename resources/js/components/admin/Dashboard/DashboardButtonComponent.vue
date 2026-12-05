<template>
  <div class="relative flex flex-col gap-[10px] rounded-[12px] border bg-card p-[14px] transition-colors hover:border-primary md:flex-row md:items-center md:gap-[14px] md:rounded-[10px] md:py-[14px] md:pr-[12px] md:pl-[14px]">
    <span
      class="flex size-[36px] shrink-0 items-center justify-center rounded-[9px] bg-accent text-[15px] text-primary md:size-[40px] md:text-[16px]"
      aria-hidden="true"
    >
      <i :class="item.iconClass" />
    </span>
    <div class="min-w-0 flex-1">
      <h3 class="m-0 truncate text-[14px] font-medium md:text-[14.5px]">
        <a
          class="text-foreground outline-none after:absolute after:inset-0 after:rounded-[12px] focus-visible:after:outline-2 focus-visible:after:outline-ring md:after:rounded-[10px]"
          :href="item.url"
          :target="item.target ? item.target : null"
        >{{ item.title }}</a>
      </h3>
      <p
        v-if="meta"
        class="m-0 font-mono text-[12.5px] text-muted-foreground md:text-[13px]"
      >
        {{ meta }}
      </p>
    </div>
    <a
      v-if="createUrl"
      class="absolute top-[4px] right-[4px] z-10 flex size-[44px] shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-primary focus-visible:outline-2 focus-visible:outline-ring md:relative md:top-auto md:right-auto md:size-[32px] any-pointer-coarse:size-[44px]"
      :href="createUrl"
      :target="item.target ? item.target : null"
      :title="$t('admin.dashboard.add_new')"
      :aria-label="`${$t('admin.dashboard.add_new')}: ${item.title}`"
    >
      <i
        class="fas fa-plus"
        aria-hidden="true"
      />
    </a>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
	item: {
		type: Object,
		required: true
	}
});

/** A footer link with its own icon is not a creation link (the website card's external link): no "+". */
const createUrl = computed(() => (props.item.footer_url && !props.item.footer_icon) ? props.item.footer_url : null);

const meta = computed(() => [props.item.pills, props.item.total]
	.filter(value => value !== null && value !== undefined && value !== '')
	.join(' · '));
</script>
