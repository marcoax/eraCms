<script setup>
import {onMounted,ref,watch} from 'vue';
import useProductDiscount from '../composable/useProductDiscount';
import BaseCheckBox from '../../BaseComponent/BaseCheckBox.vue';
import InputComponent from '../../BaseComponent/BaseInput.vue';

const { deletePriceRuleItem,updateDiscountItem} = useProductDiscount();
const isMounted =ref(false);
const props = defineProps({
	item: {
		type: Object,
		required: true,
	},
});

const price_rule = ref({});

watch(
	() => price_rule,
	() => {
		if(isMounted.value) updateDiscountItem(price_rule.value);
		isMounted.value = true;
	},
	{ deep: true }
);
onMounted( () =>{
	price_rule.value=props.item;
});

</script>

<template>
  <tr>
    <td>{{ price_rule.label }} - ({{ price_rule.id }}) </td>
    <td>
      <InputComponent
        v-if="price_rule.type !== '3x2'"
        v-model.number="price_rule.amount"
        step="0.1"
        class="form-control form-control-sm"
        :placeholder="$t('product_rules.amount_hint')"
        :aria-label="$t('product_rules.amount')"
      />
    </td>
    <td>
      <InputComponent
        v-if="price_rule.type !== '3x2'"
        v-model.number="price_rule.from_quantity"
        step="1"
        class="form-control form-control-sm"
        :placeholder="$t('product_rules.from_quantity')"
        :aria-label="$t('product_rules.from_quantity')"
      />
    </td>
    <td>
      <InputComponent
        v-if="price_rule.type !== '3x2'"
        v-model.number="price_rule.to_quantity"
        step="1"
        class="form-control form-control-sm"
        :placeholder="$t('product_rules.to_quantity')"
        :aria-label="$t('product_rules.to_quantity')"
      />
    </td>
    <td class="text-center">
      <BaseCheckBox
        v-model="price_rule.is_active"
        v-model:content="price_rule.is_active"
        :aria-label="$t('product_rules.is_active')"
      />
    </td>
    <td>
      <!-- Remove price rule -->
      <button
        type="button"
        class="btn btn-outline-danger btn-sm"
        :aria-label="$t('admin.label.delete') + ': ' + price_rule.label"
        @click="deletePriceRuleItem(price_rule.id)"
      >
        <i class="fas fa-trash" />
      </button>
    </td>
  </tr>
</template>

