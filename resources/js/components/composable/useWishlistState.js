// store.js
import { reactive } from 'vue';

export const stateWishlist = reactive({
	/** @type {{ id: number }[]} */
	wishlist_items: [],
	selectedItem: null,
	quantity: {
		type: Number,
		default: 1
	},
	item_note: '',
	updateItem(id){
		this.wishlist_items = this.wishlist_items.filter(item => item.id !== id);     
	}
     
});