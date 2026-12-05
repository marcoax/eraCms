import { debounce } from 'lodash';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { HTTP } from '../../features/http-common';
import { notify, notifyConfirm, notifyError } from './useNotifier';

export default function useCartResume(initialCart) {
	const { t } = useI18n();
	const baseUrl = `${window.urlAjaxHandler}/api/store/`;
	const cart = ref(initialCart);
	const items = computed(() => cart.value?.cart_items ?? []);
	const itemQuantity = computed(() => items.value.reduce((sum, item) => sum + Number(item.quantity), 0));
	const quantityEdits = new Map();
	const quantitySenders = new Map();
	let quantityRevision = 0;
	let quantityRequest = 0;
	let confirmedQuantityRequest = 0;
	let confirmedCart = initialCart;

	function reconcileCartQuantities() {
		cart.value = {
			...confirmedCart,
			cart_items: confirmedCart.cart_items.map(item => ({
				...item,
				quantity: quantityEdits.get(item.id)?.quantity ?? item.quantity,
			})),
		};
	}

	async function sendCartQuantity(quantity, id, revision) {
		const request = ++quantityRequest;
		try {
			const { data } = await HTTP.post(`${baseUrl}cart-item-update`, { id, quantity });
			if (request > confirmedQuantityRequest) {
				confirmedQuantityRequest = request;
				confirmedCart = data.data.cart;
			}
			if (quantityEdits.get(id)?.revision === revision) quantityEdits.delete(id);
			reconcileCartQuantities();
		} catch (error) {
			if (quantityEdits.get(id)?.revision === revision) {
				quantityEdits.delete(id);
				reconcileCartQuantities();
			}
			notifyError(error?.response?.data?.message ?? error.message);
		}
	}

	function updateCartItem(quantity, item) {
		if (!Number.isFinite(quantity) || quantity < 1) quantity = 1;
		if (quantityEdits.size === 0) {
			confirmedCart = { ...cart.value, cart_items: items.value.map(row => ({ ...row })) };
		}
		const revision = ++quantityRevision;
		quantityEdits.set(item.id, { quantity, revision });
		item.quantity = quantity;
		if (!quantitySenders.has(item.id)) quantitySenders.set(item.id, debounce(sendCartQuantity, 300));
		quantitySenders.get(item.id)(quantity, item.id, revision);
	}

	async function deleteCartItem(id) {
		const result = await notifyConfirm(
			t('store.items.remove'),
			`<h4>${t('store.items.are_you_sure_to_remove')}</h4>`,
			t('website.btn_yes'),
			t('website.btn_no'),
		);
		if (!result.isConfirmed) return;

		try {
			const { data } = await HTTP.post(`${baseUrl}cart-item-remove`, { id });
			confirmedCart = data.data.cart;
			reconcileCartQuantities();
			window.cartBus.emit('DELETE_ITEM_FROM_CART', data.data);
			notify(data.msg);
		} catch (error) {
			notifyError(error);
		}
	}

	async function deleteCartCoupon() {
		const result = await notifyConfirm(
			t('store.order.discount.delete_coupon'),
			`<h4>${t('store.order.discount.are_you_sure_to_remove')}</h4>`,
			t('website.btn_yes'),
			t('website.btn_no'),
		);
		if (!result.isConfirmed) return;

		try {
			const { data } = await HTTP.delete(`${baseUrl}coupon-remove`);
			notify(data.msg);
			confirmedCart = data.data.cart;
			reconcileCartQuantities();
		} catch (error) {
			notifyError(error);
		}
	}

	return { cart, items, itemQuantity, updateCartItem, deleteCartItem, deleteCartCoupon };
}
