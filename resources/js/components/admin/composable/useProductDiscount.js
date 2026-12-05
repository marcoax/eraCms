import { adminRequest } from '../../../admin/admin-request';
import i18n from '../../../admin/i18n/i18n';
import { apiNotifier, notifyError } from '../../composable/useNotifier';
import { stateProductDiscount } from './useProductDiscountStore';

/** Changes product price rules through the admin transport; failed actions preserve the list. */
export default function useProductDiscount() {
	const baseAddProductDiscount = `${window._ADMIN_SERVER_PATH}/api/product-discount/`;

	/** Adds a price rule only after success; a missing discount type reports translated feedback. */
	const addDiscount = async (item) => {
		if (!item.type) {
			notifyError(`${i18n.global.t('admin.label.please_select')} ${i18n.global.t('admin.label.discount_type')}`);
			return false;
		}

		const result = await adminRequest({ url: `${baseAddProductDiscount}create`, method: 'POST', data: { ...item } });
		if (result.ok) {
			stateProductDiscount.items.push(result.data);
			apiNotifier(result.message);
		}
	};

	/** Saves the edited price rule and reports success only once the server accepts it. */
	const updateDiscountItem = async (item) => {
		const result = await adminRequest({ url: `${baseAddProductDiscount}update/${item.id}`, method: 'POST', data: { ...item } });
		if (result.ok) {
			apiNotifier(result.message);
		}
	};

	/** Deletes a price rule from the list only once the server deletes it. */
	const deletePriceRuleItem = async (item_id) => {
		const result = await adminRequest({ url: `${baseAddProductDiscount}delete/${item_id}`, method: 'DELETE' });
		if (result.ok) {
			stateProductDiscount.updateItem(item_id);
			apiNotifier(result.message);
		}
	};

	return { addDiscount, stateProductDiscount, deletePriceRuleItem, updateDiscountItem };
}
