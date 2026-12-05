import LocalStorageManager from './LocalStorageManager';
import en from './../website/lang/en.json';
import it from './../website/lang/it.json';


const defaultLocale = 'it';

export default class Localization {

	/**
     * This method is used to get the app default locale.
     *
     * @return {string}
     */
	static getDefaultLocale() {

		let userLocalePreference = Localization.getUserLocalePreference();

		if(userLocalePreference) {
			return userLocalePreference;
		}
		/* Try the browser default language. */
		if(navigator.language){
			let browserLocale = navigator.language.split('-')[0];
			LocalStorageManager.setLocale(browserLocale);
			return browserLocale;
		}

		LocalStorageManager.setLocale(defaultLocale);

		return defaultLocale;
	}

	/**
     * This method is used to get the fallback locale.
     *
     * @return {string}
     */
	static getFallbackLocale() {
		return defaultLocale;
	}

	/**
     * This method is used to set the supported locales.
     *
     * @return {array}
     */
	static getSupportedLocales() {
		return {
			it: 'Italiano',
			en: 'English',
			de: 'Deutsch',
			es: 'español',
			fr:'français',
			ru: 'русский',
			zh: '简体中文',
		};
	}

	/**
     * This method is used to load the supported locales json file.
     *
     * @return {object}
     */
	static getTranslationStrings() {
		let messages = {};

		const locales = new Object();
		locales.it = it;
		locales.en = en;

		Object.keys(Localization.getSupportedLocales()).forEach((key) => {
			if(!_.isUndefined(locales,key))messages[key] = locales[key];
		});


		return messages;
	}

	/**
     * This method is used to get the app locale from localStorage.
     *
     * @return {string}
     */
	static getUserLocalePreference() {
		return LocalStorageManager.getLocale();
	}

	/**
     * This method is used to set the app locale.
     *
     * @param {string} locale
     */
	static setCurrentLocale(locale) {
		LocalStorageManager.setLocale(locale);
		//window.app.i18n.global.locale.value=locale
		//window.app.$i18n.locale.value = locale;

	}
}
