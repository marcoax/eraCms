import { ref } from 'vue';

/** simple currency formatter composition api**/
export default function currencyFormatter() {
	const currency = ref(window.StoreConfig.currency);
	const locale = ref(window._LANG);

	// format currency
	function formatCurrency(value) {
		const amount = validateNumber(value);
		return new Intl.NumberFormat(locale, {
			style: 'currency',
			currency: currency.value
		}).format(amount);
	}

	// validate number
	function validateNumber(value) {
		if (isNaN(value)) return 0;
		return value;
	}

	return { formatCurrency };
}
