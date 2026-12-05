<template>
  <div class="flex flex-col gap-[16px] md:gap-[26px]">
    <div class="flex flex-col gap-[16px] md:flex-row md:items-center md:justify-between">
      <DashBoardSearch
        v-model:section="form.section"
        v-model:search-text="form.searchText"
        :sections="sections"
      />
    </div>
    <section
      v-for="group in groups"
      :key="group.section"
      class="flex flex-col gap-[10px] md:gap-[12px]"
    >
      <h2 class="m-0 text-[11px] font-medium tracking-[.08em] text-muted-foreground uppercase">
        {{ group.label }}
      </h2>
      <div class="grid grid-cols-2 gap-[10px] md:gap-[12px] lg:grid-cols-4">
        <DashboardItem
          v-for="item in group.items"
          :key="item.url"
          :item="item"
        />
      </div>
    </section>
    <p
      v-if="items.length && !groups.length"
      class="m-0 py-8 text-center text-muted-foreground"
    >
      {{ $t('admin.dashboard.no_match') }}
    </p>
  </div>
</template>

<script setup>
import DashboardItem from './DashboardButtonComponent.vue';
import DashBoardSearch from './SearchBoxComponent.vue';
import DashboardRepository from '../repository/DashboardRepository.js';

const { form, groups, sections, items } = DashboardRepository();
</script>
