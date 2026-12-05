import { HTTP } from '../../features/http-common';
import {notify, notifyConfirm, notifyError} from './useNotifier';
import  useStore from './useStore';
import { useI18n } from 'vue-i18n';

export default function useOrderStore() {

	const baseUrl = `${window.urlAjaxHandler}/api/store/order`;
	const { t } = useI18n(); // use as global scope
	const { gotToCart } = useStore(); // use as global scope
	/**
	 * reorder action
	 * @param token
	 */
	const reorderAction = (token) =>{
		const msgHtml = '<h4>' + t('store.order.are_you_sure_to_duplicate') + '</h4>';
		const title = t('store.order.duplicate');
		const btn_yes = t('website.btn_yes');
		const btn_no = t('website.btn_no');
		notifyConfirm(title,msgHtml,btn_yes,btn_no).then((result) => {
			if (result.isConfirmed) {
				duplicateOrder(token).then(response =>{
					notify(response.data.message);
					gotToCart();
				});
			}
		});
	};

	/**
	 * this method is used to duplicate
	 * an order
	 * @returns {Promise<T>}
	 */
	const duplicateOrder = async (token) => {

		try {
			return await HTTP.get(`${baseUrl}/duplicate/${token}`);
		} catch (ex) {
			const error = ex?.response?.data?.message
				? ex.response.data.message
				: ex.message;
			notifyError(error);
		}
	};

	/**
	 * this metodh is used to resend order email notification 
	 * to user
	 * @param {*} order_token 
	 */
	const sendOrderNotification = async (order_token) =>{
		const api_url=`${baseUrl}/resend-notification/${order_token}`;
		
		await HTTP.get(api_url)
			.then(({data}) => {
				notify(data.message.text);
			}, (error) => {
				notifyError(error);
			});
	};
   
	return {reorderAction,sendOrderNotification};
}
