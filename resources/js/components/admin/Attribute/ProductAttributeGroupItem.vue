<script setup>
import ProductAttributeItem from './ProductAttributeItem.vue';
import { Collapsible, CollapsibleTrigger, CollapsibleContent } from '../ui/collapsible';

const props = defineProps({
  group: { type: Object, required: true }
});

function mapItem(item) {
  item.group = props.group.name;
  return item;
}
</script>

<template>
  <Collapsible
    v-if="group.attributes?.length > 0"
    class="overflow-hidden rounded-xl border border-input bg-card"
    :unmount-on-hide="false"
  >
    <CollapsibleTrigger
      class="group flex min-h-[44px] w-full cursor-pointer items-center justify-between gap-2 px-4 py-2 text-left font-semibold text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
      :aria-controls="'attribute-group-' + group.id"
    >
      {{ group.name }}
      <span
        aria-hidden="true"
        class="text-xs text-muted-foreground group-data-[state=open]:rotate-180"
      ><i class="fas fa-chevron-down" /></span>
    </CollapsibleTrigger>
    <CollapsibleContent as-child>
      <div
        :id="'attribute-group-' + group.id"
        class="flex flex-wrap gap-2 border-t border-input p-3"
      >
        <product-attribute-item
          v-for="item in group.attributes"
          :key="'attribute_' + item.id"
          :key-name="'attribute_' + item.id"
          :item="mapItem(item)"
          :value="false"
          event-emit="update-item-group"
        />
      </div>
    </CollapsibleContent>
  </Collapsible>
</template>
