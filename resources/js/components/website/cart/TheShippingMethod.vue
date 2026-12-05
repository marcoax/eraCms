<script lang="ts">
export default {
	name: 'TheShippingMethod'
};
</script>

<script setup lang="ts">

import { reactive,ref,computed,onMounted,nextTick } from 'vue';

interface IForm {
  shipping_method_id?:number,
  shipping_notes?:string
}

interface ShipmentItem {
  id:number,
  cart_label:string,
  unavailable?:string|null,
  hasNotes?:boolean
}

interface Props {
  itemId?: number,
  shippingNotes?:string,
  shippingMethods:ShipmentItem[];
}

const props = defineProps<Props>();

const displayNote = ref<boolean>(false);
const text = ref<string>(props.shippingNotes ?? '');
const checkedValue = ref<number|unknown>(null);
const maxChars =200;

const isChoosable = (id?:number):boolean => props.shippingMethods.some(item => item.id == id && !item.unavailable);

const form =reactive<IForm>({
	shipping_method_id:isChoosable(props.itemId) ? props.itemId : undefined,
	shipping_notes:props.shippingNotes
});

const charCounts = computed<number>( () => form.shipping_notes?.length??0);

const handleTextInput = ()=>{
	
	form.shipping_notes = text.value;
	
	if(text.value.length > maxChars){
		text.value = text.value.substring(0,200);
	}
	form.shipping_notes = text.value;
};

const shipmentNoteHandler = (id?:number)=>{

	const result = props.shippingMethods.find(( item  ) => item.id == id);
	checkedValue.value = id;

	if(result?.hasNotes){
		displayNote.value = true;
	}
	else {
		displayNote.value = false;
		form.shipping_notes = '';
	}
};
onMounted(async () => {
	await nextTick(() => {
		shipmentNoteHandler(form.shipping_method_id);
	});
	
});
</script>

<template>
  <label
    v-for="item in shippingMethods"
    :key="item.id"
    class="checkout-option"
    :class="{ 'is-disabled': !!item.unavailable }"
  >
    <input
      v-model="form.shipping_method_id"
      type="radio"
      name="shipping_method_id"
      required
      :value="item.id"
      :checked="checkedValue == item.id"
      :disabled="!!item.unavailable"
      @click="shipmentNoteHandler(item.id)"
    >
    <span
      class="checkout-option__radio"
      aria-hidden="true"
    />
    <span class="checkout-option__body">
      <span class="checkout-option__title">{{ item.cart_label }}</span>
      <small
        v-if="item.unavailable"
        class="checkout-option__note"
      >{{ item.unavailable }}</small>
    </span>
  </label>
  <div
    v-if="displayNote"
    class="checkout-field"
  >
    <label for="shipping_notes">{{ $t('store.shipping.notes') }} *</label>
    <textarea
      id="shipping_notes"
      v-model="text"
      name="shipping_notes"
      :required="displayNote"
      rows="3"
      @keyup="handleTextInput"
    />
    <small class="checkout-field__count">{{ charCounts }} / {{ maxChars }}</small>
  </div>
</template>
