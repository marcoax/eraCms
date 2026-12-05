<template>
  <tr>
    <td class="font-medium">
      {{ variant.combination }}
    </td>
    <td>
      <label class="flex flex-col gap-1">
        <span
          class="text-xs text-muted-foreground md:hidden"
          aria-hidden="true"
        >{{ $t('product_variants.code') }}</span>
        <input
          v-model="code"
          :name="`variant[${variant.id}][code]`"
          :aria-label="$t('product_variants.code') + ': ' + variant.combination"
          :aria-invalid="codeError ? 'true' : null"
          :aria-describedby="codeError ? codeErrorId : null"
          type="text"
          class="form-control font-mono"
        >
      </label>
      <p
        v-if="codeError"
        :id="codeErrorId"
        class="m-0 mt-1 text-[13px] text-destructive"
      >
        {{ codeError }}
      </p>
    </td>
    <td>
      <label class="flex flex-col gap-1">
        <span
          class="text-xs text-muted-foreground md:hidden"
          aria-hidden="true"
        >{{ $t('product_variants.price') }}</span>
        <input
          v-model="price"
          :name="`variant[${variant.id}][price]`"
          :aria-label="$t('product_variants.price') + ': ' + variant.combination"
          step="0.001"
          type="number"
          class="form-control font-mono"
        >
      </label>
    </td>
    <td>
      <label class="flex flex-col gap-1">
        <span
          class="text-xs text-muted-foreground md:hidden"
          aria-hidden="true"
        >{{ $t('product_variants.quantity') }}</span>
        <input
          v-model="quantity"
          :name="`variant[${variant.id}][quantity]`"
          :aria-label="$t('product_variants.quantity') + ': ' + variant.combination"
          step="1"
          type="number"
          class="form-control font-mono"
        >
      </label>
    </td>
    <td>
      <!-- The hidden input posts 0 while the switch is off, as the form's own switches do. -->
      <label class="flex cursor-pointer items-center gap-2 md:justify-center">
        <input
          type="hidden"
          :name="`variant[${variant.id}][is_active]`"
          value="0"
        >
        <input
          v-model="isActive"
          type="checkbox"
          role="switch"
          :name="`variant[${variant.id}][is_active]`"
          value="1"
          :true-value="1"
          :false-value="0"
          :aria-label="$t('product_variants.active') + ': ' + variant.combination"
          class="form-switch"
        >
        <span
          class="text-sm text-muted-foreground md:hidden"
          aria-hidden="true"
        >{{ $t('product_variants.active') }}</span>
      </label>
    </td>
    <td>
      <div class="flex items-center gap-2 md:justify-center">
        <!-- handle is_default variant attribute (use hidden field to update value on back-end) -->
        <input
          v-model="isDefault"
          type="hidden"
          :name="`variant[${variant.id}][is_default]`"
        >
        <check-box-item
          :key-name="`variant[${variant.id}][is_default]`"
          :item="variant"
          :value="isDefault"
          event-emit="set-default-variant"
        />
        <label
          class="text-sm text-muted-foreground md:hidden"
          :for="`checkbox-variant[${variant.id}][is_default]`"
          aria-hidden="true"
        >{{ $t('product_variants.combination_default') }}</label>
      </div>
    </td>
    <td class="list-actions">
      <div class="flex items-center justify-end gap-0.5">
        <!-- Edit variant button -->
        <button
          type="button"
          class="btn"
          :aria-label="$t('admin.label.edit') + ': ' + variant.combination"
          @click="editItem(variant.id)"
        >
          <i
            class="fas fa-pen"
            aria-hidden="true"
          />
        </button>
        <!-- Remove variant button -->
        <button
          type="button"
          class="btn btn-outline-danger"
          :aria-label="$t('admin.label.delete') + ': ' + variant.combination"
          @click="$emit('deleteVariant')"
        >
          <i
            class="fas fa-trash"
            aria-hidden="true"
          />
        </button>
      </div>
    </td>
  </tr>
</template>

<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import CheckBoxItem from './ProductVariantListCheckBoxItem.vue';

const props = defineProps({
	variant: { type: Object, required: true },
	index: { type: Number, default: null },
	/** The validation errors of the last save, keyed like `variant.12.code`. */
	fieldErrors: { type: [Object, Array], default: () => ({}) },
	/** The values the last failed save submitted, keyed by variant id. */
	submitted: { type: [Object, Array], default: () => ({}) },
});

defineEmits(['deleteVariant']);

/** The row shows what the operator submitted until a save succeeds, then the server's values. */
const initial = { ...props.variant, ...props.submitted?.[props.variant.id] };
const code = ref(initial.code ?? '');
const price = ref(initial.price);
const quantity = ref(initial.quantity);
// Submitted values come back as strings: '0' would read as checked.
const isActive = ref(Number(initial.is_active));
const isDefault = ref(Number(initial.is_default));

const codeErrorId = computed(() => `variant-${props.variant.id}-code-error`);
const codeError = computed(() => props.fieldErrors?.[`variant.${props.variant.id}.code`]?.[0] ?? null);

watch(() => props.variant, (variant) => {
	code.value = variant.code ?? '';
	price.value = variant.price;
	quantity.value = variant.quantity;
	isActive.value = Number(variant.is_active);
	isDefault.value = Number(variant.is_default);
});

onMounted(() => {
	emitterHub.on('set-default-variant', setDefaultVariant);
});

onBeforeUnmount(() => {
	emitterHub.off('set-default-variant', setDefaultVariant);
});

function editItem(id) {
	location.href = `${window._ADMIN_SERVER_PATH}/edit/productvariants/${id}`;
}

/** Makes this row the default variant when it is the one checked, and clears it otherwise. */
function setDefaultVariant({ item, checked }) {
	if (props.variant.id != item.id) isDefault.value = 0;
	else {
		isDefault.value = (checked) ? 1 : 0;
	}
	emitterHub.emit('unset-default', { 'item': item, 'checked': false });
}
</script>
