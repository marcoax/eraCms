import {onMounted, ref, watch} from 'vue';
 
export function useLocalStorage(initialValue:unknown, key:string) {
	const val = ref<unknown>(initialValue);
 
	onMounted(() => {
		const storageVal = window.localStorage.getItem(key);
 
		if (storageVal) {
			val.value = JSON.parse(storageVal);
		}
 
		watch(
			val,
			val => {
				window.localStorage.setItem(key, JSON.stringify(val));
			},
			{deep: true}
		);
	});
 
	return val;
}