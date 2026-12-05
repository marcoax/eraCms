import { reactive } from 'vue';
import { HTTP } from '../../features/http-common';
import { notify, notifyError } from './useNotifier';
import { debounce } from 'lodash';
import { useI18n } from 'vue-i18n';

export default function useStore() {

	const baseUrl = `${window.urlAjaxHandler}/api/store/`;
	const addToCartUrl = `${baseUrl}cart-item-add`;
	const cartState = reactive({ item: {}, status: {}, variant: {}, image: null, meta: {} ,cartBag:{}});
	const updateItemQuantityUrl =`${baseUrl}cart-item-update`;
	const updateItemQuantityStepperUrl =`${baseUrl}cart-item-update-stepper`;
	const { t } = useI18n(); // use as global scope

	const addToCart = (quantity, item = cartState.item) => {

		return HTTP.post(addToCartUrl, {
			quantity: quantity,
			note: item.note,
			product_id: item.product_id,
			product_variant_id: item.product_variant_id
		})
			.then(refreshCart)
			.catch(ex => {
				//self.errors.push(e)
				const error = ex?.response?.data?.message
					? ex.response.data.message
					: ex.message;
				notifyError(error);
			});
	};

	const refreshCart = ({ data }) => {
		if(data.message?.text)notify(data.message.text);
		cartBus.emit('ADD_ITEM_TO_CART', data.data);
		return data.data;
	};

	/*
		const validateQuantity = (item, quantity) => {

			if (quantity >= item.max_quantity) quantity = item.max_quantity;
			else if (quantity < item.min_quantity) quantity = item.min_quantity;
			else quantity = roundStep(quantity, item.step_quantity, item.step_quantity);
			return (quantity) ? quantity : item.min_quantity;
		};

		const roundStep = (number, offset, increment) => {
			return Math.ceil((number - offset) / increment) * increment + offset;
		};

		const gotToCheckOut = (url) => {
			// Short delay so a quantity the user just changed is saved first.
			setTimeout(function () {
				window.location = url;
			}, 500);
		};
		const updateNote = debounce((item) => {
			return HTTP.post(addNoteToCartItemUrl, {
				id: item.id,
				note: item.note,
			})
				.then(
					(response) => {
						notify(response?.data?.message);
					}
				)
				.catch(ex => {
					let error = ex?.response?.data?.message
						? ex.response.data.message
						: ex.message;
					notifyError(error);
				});
		}, 1000);

		function updateCartItems({ data }) {
			cartBus.emit('DELETE_ITEM_FROM_CART', data.data);
			notify(data.msg);
		}*/
	const updateItemQuantity =  debounce((item) =>{
		return HTTP.post(updateItemQuantityUrl, {
			id: item.id,
			quantity: item.quantity,
		})

			//.then(refreshCart)
			.catch(ex => {
				//self.errors.push(e)
				const error = ex?.response?.data?.message
					? ex.response.data.message
					: ex.message;
				notifyError(error);
			});

	}, 100);

	/**
	 * This method it used to handle quantity change from
	 * catalog list. (/catalogo ect)
	 *
	 * @param {*} cart_item
	 * @param {*} quantity
	 * @param {*} action
	 * @returns
	 */
	const updateQuantityFromStepper = async (cart_item,quantity,action='decrement') => {

		return HTTP.post(updateItemQuantityStepperUrl, {
			id: cart_item.id,
			action: action,
			quantity: quantity,

		})
			.then(refreshCart)
			.catch(ex => {
				//self.errors.push(e)
				const error = ex?.response?.data?.message
					? ex.response.data.message
					: ex.message;
				notifyError(error);
			});
	};

	/**
	 * notify if product its not present
	 * in items catalogue
	 * @param item_code
	 */
	const notifyProductNotFound = (item_code) =>{
		const message =  t('errors.item_code_not_found', { code: item_code });
		notifyError(message);
	};

	/**
	 *  generic notify error
	 * @param message
	 */
	const notifyWarning = message => notifyError(message);

	/**
	 * redirect to cart
	 * @returns {string}
	 */
	const gotToCart = () =>location.href = window.urlAjaxHandler + '/cart';


	return { notifyWarning,notifyProductNotFound, addToCart,cartState, gotToCart,updateItemQuantity,updateQuantityFromStepper };
}
