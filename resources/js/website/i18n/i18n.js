import { createI18n } from 'vue-i18n';
import Localization from '@/Classes/Localization';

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
	locale: window._LANG,
	fallBackLocale: Localization.getFallbackLocale(),
	messages: Localization.getTranslationStrings(),
	numberFormats
});

export default i18n;

