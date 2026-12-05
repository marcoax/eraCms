<template>
  <div class="@container flex flex-col gap-2">
    <div class="flex flex-col gap-2.5 @lg:flex-row @lg:items-stretch">
      <div class="flex min-h-12 min-w-0 flex-1 flex-wrap items-center gap-1.5 rounded-lg border border-input bg-background p-2">
        <div
          v-for="item in selectedItems"
          :key="'selected_item'+item.id"
          class="inline-flex h-[46px] max-w-full items-center gap-1.5 rounded-md border border-input bg-card pr-0 pl-2.5 text-sm sm:h-8 sm:pr-1 any-pointer-coarse:h-[46px] any-pointer-coarse:pr-0"
        >
          <span
            v-if="item.color"
            class="size-2.5 shrink-0 rounded-[3px] border border-input"
            :style="'background-color:'+item.color"
          />
          <span class="min-w-0 break-words"><span class="text-muted-foreground">{{ item.group }}:</span> <span class="font-medium">{{ item.name }}</span></span>
          <button
            type="button"
            class="inline-flex size-[44px] shrink-0 cursor-pointer items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring sm:size-6 any-pointer-coarse:size-[44px]"
            :aria-label="$t('admin.label.delete') + ': ' + item.name"
            @click="removeItem(item)"
          >
            <i
              class="fas fa-xmark text-xs"
              aria-hidden="true"
            />
          </button>
        </div>
        <span
          v-if="selectedItems.length === 0"
          class="px-1.5 text-sm text-muted-foreground"
        >{{ $t('product_variants.no_values_selected') }}</span>
      </div>
      <button
        type="button"
        class="btn btn-primary h-12 px-5 leading-tight whitespace-nowrap normal-case tracking-normal @lg:min-w-56 aria-disabled:cursor-wait aria-disabled:opacity-65"
        :aria-disabled="isGenerating ? 'true' : null"
        @click="generateCombination"
      >
        <i
          :class="isGenerating ? 'fas fa-circle-notch fa-spin' : 'fas fa-wand-magic-sparkles'"
          aria-hidden="true"
        />
        {{ newCombinationCount > 0 ? $t('product_variants.generate_count', { count: newCombinationCount }, newCombinationCount) : $t('product_variants.generate') }}
      </button>
    </div>
    <p
      class="m-0 min-h-5 text-sm text-muted-foreground"
      role="status"
    >
      {{ statusMessage }}
    </p>
  </div>
</template>

<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { adminRequest } from '../../../admin/admin-request';
import { notifyError } from '../../composable/useNotifier';

const props = defineProps({
	productId: { type: Number, default: 0 },
	variants: { type: Array, default: () => [] }
});

const { t } = useI18n();
const selectedItems = ref([]);
const isGenerating = ref(false);

/** Counts the selected cross-group combinations minus variants the product already has. */
const newCombinationCount = computed(() => {
	if (selectedItems.value.length === 0) return 0;
	const groups = {};
	selectedItems.value.forEach(item => { (groups[item.group_id] ??= []).push(item.id); });
	let combinations = [[]];
	Object.values(groups).forEach(ids => {
		combinations = combinations.flatMap(combination => ids.map(id => [...combination, id]));
	});
	const combinationKey = ids => ids.map(Number).sort((a, b) => a - b).join('_');
	const existing = new Set(props.variants.map(variant => combinationKey(String(variant.combination_path).split('_'))));
	return combinations.filter(combination => !existing.has(combinationKey(combination))).length;
});

const statusMessage = computed(() => {
	if (isGenerating.value) return t('product_variants.combinations_in_progress');
	if (selectedItems.value.length > 0 && newCombinationCount.value === 0) return t('product_variants.combinations_already_exist');
	return '';
});

onMounted(() => {
	emitterHub.on('update-item-group', updateProductAttributeBox);
});

onBeforeUnmount(() => {
	emitterHub.off('update-item-group', updateProductAttributeBox);
});

function updateProductAttributeBox({ item, checked }) {
	if (checked === true) {
		addItem(item);
	} else {
		removeItem(item);
	}
}

function removeItem(item) {
	const index = findItemIndex(item);
	selectedItems.value.splice(index, 1);
	emitterHub.emit('unset-attribute', item, false);
	return false;
}

function addItem(item) {
	const index = findItemIndex(item);
	if (index == -1) selectedItems.value.push(item);
}

function findItemIndex(item) {
	return selectedItems.value.findIndex(obj => obj.id === item.id);
}

function generateCombination() {
	if (selectedItems.value.length > 0) {
		if (isGenerating.value) return;
		isGenerating.value = true;
		const bodyFormData = new FormData();
		selectedItems.value.forEach(v => {
			bodyFormData.append('options[' + v.group_id + '][]', v.id);
		});

		const url = `${window._ADMIN_SERVER_PATH}/api/advanced-product/product/${props.productId}/generate_variant`;
		adminRequest({ url, method: 'POST', data: bodyFormData })
			.then((result) => {
				if (result.ok) {
					resetCombination();
					emitterHub.emit('reload-combination');
				}
			}).finally(() => {
				isGenerating.value = false;
			});
	} else {
		notifyError(t('product_variants.no_combination_selected'));
	}
}

function resetCombination() {
	emitterHub.emit('unset-attribute', 'all', false);
	selectedItems.value = [];
}
</script>
