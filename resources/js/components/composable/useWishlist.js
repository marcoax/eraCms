import { HTTP } from '../../features/http-common';
import { notify, notifyError,notifyConfirm } from './useNotifier';
import { useI18n } from 'vue-i18n';
import store from '../website/product/support/store';
import { stateWishlist } from './useWishlistState';

export default function useWishlist() {

	const baseWishlistUrl = `${window.urlAjaxHandler}/api/wishlist`;
	const { t } = useI18n(); // use as global scope
	const deleteWishlistItem =(id) => {

		const msgHtml = '<h4>' + t('store.wishlist.are_you_sure_to_remove') + '</h4>';
		const title = t('store.wishlist.items.remove');
		const btn_yes = t('website.btn_yes');
		const btn_no = t('website.btn_no');
		notifyConfirm(title,msgHtml,btn_yes,btn_no).then((result) => {
			/* Read more about isConfirmed, isDenied below */
			if (result.isConfirmed) {
				deleteItemFromWishlist(id);
			}
		});

	};

	/**
	 *
	 * @returns {Promise<void>}
	 */
	const addProductToWishlist = async (quantity=1) => {
		try {
			const response = await HTTP.post(`${baseWishlistUrl}/add_item`, {
				product_code: store.state.product.code,
				quantity: quantity,
				product_variant_id: store.getters.getVariantId(),
				note: stateWishlist.item_note || null,
			});
			notify(response.data.message);
		} catch (ex) {
			if (ex?.response?.status === 401) {
				notifyError(t('store.wishlist.sign_in_required'));
				return;
			}

			const error = ex?.response?.data?.message
				? ex.response.data.message
				: ex.message;
			notifyError(error);
		}
	};

	/**
	 *
	 * @param id
	 * @returns {Promise<void>}
	 */
	const deleteItemFromWishlist = async (id) =>{
		try {
			const result = await HTTP.post(`${baseWishlistUrl}/delete_item`, { id });
			stateWishlist.updateItem(id);
			return updateWishlistItems(result);
		} catch (ex) {
			const error = ex?.response?.data?.message
				? ex.response.data.message
				: ex.message;
			notifyError(error);
		}
	};
	const updateWishlistItems = ({data}) => {
		notify(data.message);
	};

	return { updateWishlistItems,addProductToWishlist,deleteItemFromWishlist,deleteWishlistItem,stateWishlist};

}