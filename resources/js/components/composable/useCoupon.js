import { HTTP } from '../../features/http-common';
import { notifyError } from './useNotifier';
import { isEmpty } from 'lodash';

import {ref} from 'vue';

export default function useCoupon() {

	const url= '/api/store/validate-coupon';
	const url_delete = '/api/store/coupon-remove';

	const coupon = ref(null);
	const error = ref(null);

	const compose_url = () =>`${url}?code=${coupon.value}`;

	const addCoupon = () => {
		error.value = false;
		if (isEmpty(coupon.value)) {
			error.value = true;
			return;
		}
		validateCoupon();
	};

	const validateCoupon=() => {
		HTTP.get(compose_url())
			.then(response => {
				if (response.data.status == 'OK') location.reload();
			})
			.catch(ex => {
				error.value = true;
				const errorMessage = ex?.response?.data?.message
					? ex.response.data.message
					: ex.message;
				notifyError(errorMessage);
			});
	};

	const removeDiscount =() =>{
		return HTTP.delete(url_delete)
			.then(response => {
				if (response.data.status === 'OK') location.reload();
			})
			.catch(ex => {
				const errorMessage = ex?.response?.data?.message
					? ex.response.data.message
					: ex.message;
				notifyError(errorMessage);
			});
	};
	return { addCoupon,removeDiscount,error,coupon };
}
