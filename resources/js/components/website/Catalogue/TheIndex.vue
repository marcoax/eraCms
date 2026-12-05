<script lang="ts">
export default {
	name: 'TheCatalogueIndex',
	components: { CatalogueListThumbItem }
};
</script>
<script setup lang="ts">

import { onMounted,computed ,reactive,provide} from 'vue';
import useSearchable from '../../composable/useSearchable';
import useGridSwitcher from '../../composable/useGridSwitcher';

import BasePaginator from '../../BaseComponent/BasePaginator.vue';
import BaseTable from '../../BaseComponent/BaseTable.vue';
import BaseGridSwitch from '../../BaseComponent/BaseGridSwitch.vue';

import CatalogueListTableHeader from './CatalogueListTableHeader.vue';
import CatalogueListTableRow from './CatalogueListTableRow.vue';
import type GridMode from '../../types/gridModeTerm';
import type Product from '../../types/productType';
import CatalogueListThumbItem from './CatalogueListThumbItem.vue';

const url:string = window.urlAjaxHandler + '/api/catalogue';

interface StateInterface {
  search: Search;
}

interface Search {
  word: string;
  category: number|string;
  is_active:number|null
  mode?:GridMode
}
interface Props{
  categories:{ id:number|string; title:string }[];
  cartItems: { id: number; code: string; quantity: number }[];
  storeEnabled: boolean;
  showPrices: boolean;
}
const props = defineProps<Props>();
provide(/* key */ 'cart_items', props.cartItems);
const search:StateInterface = reactive({
	search: {
		word: '',
		is_active: null,
		category: '',
		mode:'list'
	}
});

const { state,searchMethod,getData } = useSearchable(url,search);
const {getStoredLayout,storeLayout} = useGridSwitcher();
const productsBag = computed<Product[]>(() => state.items);
const categories = computed(() => props.categories);
const paginateItems = (url:string) => getData(url);

const updateLayout = (mode:GridMode) =>{
	state.mode=mode;
	storeLayout(mode);
};

onMounted(async () => {
	getData(url);
	state.mode= (await getStoredLayout()).value as GridMode;
});
</script>

<template>
  <div class="grid min-w-0 gap-4">
    <div class="grid gap-3 rounded-card bg-surface p-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end md:p-6">
      <label class="grid min-w-0 gap-1">
        <span class="font-mono text-xs text-ink-700 uppercase">{{ $t('website.search_by') }} {{ $t('store.product.search_by') }}</span>
        <input
          v-model="state.search.word"
          type="search"
          class="min-h-11 w-full rounded-xl border border-ink-500 px-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
          @input="searchMethod"
        >
      </label>
      <label class="grid min-w-0 gap-1">
        <span class="font-mono text-xs text-ink-700 uppercase">{{ $t('store.product.category') }}</span>
        <select
          v-model="state.search.category"
          class="min-h-11 w-full rounded-xl border border-ink-500 bg-surface px-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
          name="category"
          @change="searchMethod"
        >
          <option value="">{{ $t('store.product.all_categories') }}</option>
          <option
            v-for="category in categories"
            :key="category.id"
            :value="category.id"
          >
            {{ category.title }}
          </option>
        </select>
      </label>
      <BaseGridSwitch
        :mode="state.mode as GridMode"
        @update-mode="updateLayout"
      />
    </div>

    <div
      v-if="productsBag.length && state.mode === 'list'"
      class="max-w-full overflow-x-auto rounded-card bg-surface p-4 focus-visible:outline-2 focus-visible:outline-accent md:p-6"
      tabindex="0"
      role="region"
      :aria-label="$t('store.product.layout.list')"
    >
      <BaseTable class="min-w-[700px] table-hover">
        <template #header>
          <CatalogueListTableHeader
            :store-enabled="storeEnabled"
            :show-prices="showPrices"
          />
        </template>
        <CatalogueListTableRow
          v-for="product in productsBag"
          :key="product.id"
          :product="product"
          :store-enabled="storeEnabled"
          :show-prices="showPrices"
        />
      </BaseTable>
    </div>
    <div
      v-else-if="productsBag.length && state.mode === 'grid'"
      class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
    >
      <CatalogueListThumbItem
        v-for="product in productsBag"
        :key="product.id"
        :product="product"
        :show-prices="showPrices"
      />
    </div>
    <p
      v-else-if="!state.loading && !state.errorMessage && !productsBag.length"
      class="m-0 rounded-card border border-dashed border-ink-500 p-6 text-center text-ink-700"
      role="status"
    >
      {{ $t('website.product.no_product_found') }}
    </p>

    <BasePaginator
      v-if="state.meta"
      :data-set="state.meta"
      @changed="paginateItems"
    />
  </div>
</template>
