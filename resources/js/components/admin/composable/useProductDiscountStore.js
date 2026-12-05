import {reactive} from 'vue';

export const stateProductDiscount = reactive({
	items: {},
	updateItem(id){
		this.items = this.items.filter(item => item.id !== id);
	}
});