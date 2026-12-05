import {debounce} from 'lodash';
import useFetch from './use-fetch';
import {reactive, watch} from 'vue';

/**
 * @template {object} T
 * @param {string} url
 * @param {T} [searchOption]
 */
export default function useSearchable(url,searchOption={}) {

	const stateDefault = reactive({
		search: {
			word: '',
		},
		loading: true,
		items: [],
		errorMessage: null,
		meta:null,
		mode:''
	});

	const state = reactive(Object.assign({}, stateDefault, searchOption));

	watch(state,(oldValue,newValue)=>{
		console.log(oldValue.search,newValue.search);
	},{deep:true});

	const getData = (url) => {
		const { data, error, loading, meta } = useFetch(url);
		state.items = data;
		state.meta = meta;
		state.loading = loading;
		state.errorMessage = error;
	};
	function queryString(dataObject) {
		const filters = Object.entries(dataObject)
			.filter(([, value]) => value != null && value !== '');
		return new URLSearchParams(filters).toString();
	}

	const searchMethod = debounce(() => {
		const queryData = queryString(state.search);
		if (!_.isEmpty(queryData)) getData(url + '?' + queryData);
		else getData(url);
	}, 300);
	return {getData,searchMethod,state};
}
