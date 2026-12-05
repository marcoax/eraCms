<template>
  <div class="flex flex-col gap-3">
    <product-attribute-group-item
      v-for="group in AttributeGroupItems"
      :key="'group_'+group.id"
      :group="group"
    />
  </div>
</template>

<script setup lang="ts">
import type { ComputedRef } from 'vue';
import ProductAttributeGroupItem from './ProductAttributeGroupItem.vue';
import AttributesRepository from '../repository/AttributeRepository';

const { AttributeGroupItems } = AttributesRepository() as { AttributeGroupItems: ComputedRef<{ id: number }[] | null> };
</script>
