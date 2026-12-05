import { createI18n } from 'vue-i18n';
import it from './../lang/it.json';
import en from './../lang/en.json';

const numberFormats = {
	'en': {
		currency: {
			style: 'currency', currency: 'EUR', notation: 'standard'
		},
		decimal: {
			style: 'decimal', minimumFractionDigits: 2, maximumFractionDigits: 2
		},
		percent: {
			style: 'percent', useGrouping: false
		}
	},
	'it': {
		currency: {
			style: 'currency', currency: 'EUR', notation: 'standard'
		},
		decimal: {
			style: 'decimal', minimumFractionDigits: 2, maximumFractionDigits: 2
		},
		percent: {
			style: 'percent', useGrouping: false
		}
	},

};

const i18n = createI18n({
	legacy: false, // you must set `false`, to use Composition API
	locale: window._LOCALE, // set locale
	fallbackLocale: 'en', // set fallback locale
	messages: { it, en },
	numberFormats
});

export default i18n;

