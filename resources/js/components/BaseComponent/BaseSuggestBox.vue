<script setup>
import { reactive, ref } from 'vue';
import { debounce } from 'lodash';
import useQueryMapper from '../../composable/use-query-mapper';
import useFetch from '../../composable/use-fetch';
const { queryString } = useQueryMapper();
const emit = defineEmits(['setResult']);
const props = defineProps({
	label: {
		type: String,
		default: 'Search',
	},

	targetUrl: {
		type: String,
		required: true,
	},
	placeholder: {
		type: String,
		default: '',
	},
});

const url = `${window.urlAjaxHandler}api/${props.targetUrl}`;

const state = reactive({
	search: {
		word: '',
		limit: 10,
	},
	loading: true,
	items: [],
	errorMessage: null,
	showResult: false,
	selectedItem: {},
	curItem: 0,
});
const label = ref(props.placeholder);

const searchMethod = debounce(() => {
	const queryData = queryString(state.search);
	if (!_.isEmpty(queryData)) getData(url + '?' + queryData);
	else getData(url);
}, 300);

const selectItem = (item) => {
	emit('setResult', item);
	state.selectedItem = item;
	state.showResult = false;
	state.search.word = item.suggest_label.trim();
};

const scrollSuggests = (e) => {
	if (e.key == 'ArrowDown') {
		if (state.curItem >= state.items.length - 1) state.curItem = 0;
		else state.curItem++;
	}
	if (e.key == 'ArrowUp') {
		if (state.curItem < 0) state.curItem = 0;
		else state.curItem--;
	}
};
const sendRequest = () => {
	if (state.items?.length > 0) {
		const item = state.items[state.curItem];
		selectItem(item);
	}
};

function getData(url) {
	if (state.search.word == '') {
		state.items = null;
		state.showResult = false;
		return;
	} else {
		const { data, error, loading, meta } = useFetch(url);
		state.curItem = 0;
		state.items = data;
		state.meta = meta;
		state.loading = loading;
		state.errorMessage = error;
		state.showResult = true;
	}
}

</script>

<template>
  <div class="search-box-suggest position-relative">
    <div class="input-group input-group-gray bg-white">
      <div>
        <span
          id="search-input"
          class="input-group-text"
        >
          <i class="fas fa-search fa-lg text-white" />
        </span>
      </div>
      <input
        v-model="state.search.word"
        type="text"
        class="form-control search-input"
        :placeholder="label"
        :aria-label="label"
        aria-describedby="search-input"
        @input="searchMethod"
        @keydown="scrollSuggests"
        @keyup.enter="sendRequest"
      >
      <div
        v-if="state.showResult"
        class="search-box-results"
      >
        <div v-if="state.items.length > 0">
          <div
            v-for="(result, index) in state.items"
            :key="result.code"
            class="search-box-results-item"
            :class="{ active: state.curItem == index }"
            @click="selectItem(result)"
          >
            {{ result.suggest_label }}
          </div>
        </div>
        <div
          v-else-if="!state.loading"
          class="search-box-results-item-not-found"
        >
          {{ $t("general.no_items_found") }}
        </div>
      </div>
    </div>
  </div>
</template>
