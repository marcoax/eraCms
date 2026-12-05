<template>
  <section
    v-if="!error || variants?.length"
    class="flex min-w-0 flex-col gap-3"
  >
    <h3 class="m-0 flex items-center gap-2 text-[15px] font-semibold text-foreground">
      {{ $t('product_variants.combinations') }}
      <span class="rounded-full bg-muted px-2 font-mono text-xs font-medium text-muted-foreground">{{ variants?.length ?? 0 }}</span>
    </h3>
    <div
      v-if="variants?.length > 0"
      class="variant-list"
    >
      <table class="admin-table variant-table">
        <thead>
          <tr>
            <th scope="col">
              {{ $t('product_variants.combinations') }}
            </th>
            <th scope="col">
              {{ $t('product_variants.code') }}
            </th>
            <th scope="col">
              {{ $t('product_variants.price') }}
            </th>
            <th scope="col">
              {{ $t('product_variants.quantity') }}
            </th>
            <th
              scope="col"
              class="text-center"
            >
              {{ $t('product_variants.active') }}
            </th>
            <th
              scope="col"
              class="text-center"
            >
              {{ $t('product_variants.combination_default') }}
            </th>
            <th scope="col">
              <span class="sr-only">{{ $t('admin.label.actions') }}</span>
            </th>
          </tr>
        </thead>
        <tbody>
          <row-item
            v-for="(item,index) in variants"
            :key="'variant_'+item.id"
            :index="index"
            :variant="item"
            :field-errors="fieldErrors"
            :submitted="submitted"
            @delete-variant="$emit('deleteVariant', item)"
          />
        </tbody>
      </table>
    </div>
    <p
      v-else
      class="m-0 rounded-lg border border-dashed border-input bg-card px-4 py-8 text-center text-muted-foreground"
    >
      {{ $t('product_variants.no_combination_found') }}
    </p>
  </section>
  <p
    v-if="error"
    class="m-0 text-destructive"
  >
    {{ error }}
  </p>
</template>

<script setup>
import RowItem from './ProductVariantListItem.vue';

defineProps({
	variants: {
		type: Array,
		default: null
	},
	error: {
		type: String,
		default: null
	},
	fieldErrors: {
		type: [Object, Array],
		default: () => ({})
	},
	submitted: {
		type: [Object, Array],
		default: () => ({})
	}
});

defineEmits(['deleteVariant']);
</script>
