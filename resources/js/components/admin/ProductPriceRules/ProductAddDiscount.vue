
<script setup>
import { inject, reactive,onMounted } from 'vue';
import useProductDiscount  from '../composable/useProductDiscount';

import BaseSelect from './../../BaseComponent/BaseSelect.vue';
import BaseCheckBox from './../../BaseComponent/BaseCheckBox.vue';
import BaseInput from './../../BaseComponent/BaseInput.vue';
const { addDiscount} = useProductDiscount();

const discountItem = reactive({
	code:null,
	type:null,
	amount:null,   
	from_quantity:null,
	to_quantity:null,
	is_active:true,

});
const props = defineProps({
	code:{
		type:String,
		required:true
	}
});

const rules = inject('rules');

onMounted(() => {
	discountItem.code = props.code;
	discountItem.type = rules.at(0).id;
});
</script>

<template>
  <div class="rounded-sm bg-muted p-4">
    <div class="grid grid-cols-2 items-end gap-4 md:flex md:flex-wrap">
      <div class="col-span-2 flex min-w-0 flex-col gap-2 md:w-64">
        <BaseSelect
          v-model="discountItem.type"
          :options="rules"
          :label="$t('product_rules.rules')"
          class="h-[40px]"
        />
      </div>
      <template v-if="discountItem.type !== '3x2'">
        <div class="min-w-0 md:flex-1">
          <BaseInput
            v-model.number="discountItem.amount"
            :label="$t('product_rules.amount')"
            step="0.1"
            type="number"
            class="form-control h-[40px]"
            :placeholder="$t('product_rules.amount_hint')"
          />
        </div>
        <div class="min-w-0 md:flex-1">
          <BaseInput
            v-model="discountItem.from_quantity"
            :label="$t('product_rules.from_quantity')"
            type="text"
            class="form-control h-[40px]"
            :placeholder="$t('product_rules.from_quantity')"
          />
        </div>
        <div class="min-w-0 md:flex-1">
          <BaseInput
            v-model="discountItem.to_quantity"
            :label="$t('product_rules.to_quantity')"
            type="number"
            class="form-control h-[40px]"
            :placeholder="$t('product_rules.to_quantity')"
          />
        </div>
      </template>
      <div class="flex min-h-[40px] items-center">
        <BaseCheckBox
          v-model="discountItem.is_active"
          class="size-[20px]"
          :label="$t('product_rules.is_active')"
        />
      </div>
  
      <div>
        <button
          type="button"
          class="btn btn-primary h-[40px]"
          @click="addDiscount(discountItem)"
        >
          {{ $t('admin.label.insert') }}
        </button>
      </div>
    </div>
  </div>
</template>
