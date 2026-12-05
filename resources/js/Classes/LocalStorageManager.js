const LOCALE = 'app_locale';
const JWT_TOKEN = 'app_jwt_token';
const REDIRECT_AFTER_LOGIN_PATH = 'app_redirect_after_login_path';
const PIN =  'app_pin';
const PIN_DATA =  'app_pin_data';
const TOUR_ID =  'app_tour_id';
const SHOP_ID = 'app_shop';
const SHOP_ID_DEMO = 1;
const USER_TOURS = 'app_user_tours';

export default class LocalStorageManager {
	/**
     * This method is used to set the locale.
     *
     * @param {strin} locale
     */
	static setLocale(locale) {
		localStorage.setItem(LOCALE, locale);
	}

	/**
     * This method is used to get the locale.
     *
     * @return {string}
     */
	static getLocale() {
		return localStorage.getItem(LOCALE);
	}

	/**
     * This method is used to set the jwt token.
     *
     * @param {string} token
     */
	static setJwtToken(token) {
		localStorage.setItem(JWT_TOKEN, token);
	}

	/**
     * This method is used to get the jwt token.
     *
     * @return {string}
     */
	static getJwtToken() {
		return localStorage.getItem(JWT_TOKEN);
	}

	/**
     * This method is used to remove the JWT_TOKEN from localstorage.
     */
	static removeJwtToken() {
		localStorage.removeItem(JWT_TOKEN);
	}

	/**
     * This method is used to set the redirect after login route.
     *
     * @param {string} path
     */
	static setRedirectAfterLoginPath(path) {
		localStorage.setItem(REDIRECT_AFTER_LOGIN_PATH, path);
	}

	/**
     * This method is used to get the redirect after login route.
     *
     * @return {string}
     */
	static getRedirectAfterLoginPath() {
		return localStorage.getItem(REDIRECT_AFTER_LOGIN_PATH);
	}

	/**
     * This method is used to remove the REDIRECT_AFTER_LOGIN_PATH from localstorage.
     */
	static removeRedirectAfterLoginPath() {
		localStorage.removeItem(REDIRECT_AFTER_LOGIN_PATH);
	}

	static setPin(pin) {
		localStorage.setItem(PIN,pin);
	}

	static getPin() {
		return localStorage.getItem(PIN);
	}

	static setTourId(tour_id) {
		localStorage.setItem(TOUR_ID,tour_id);
	}

	static getTourId() {
		return localStorage.getItem(TOUR_ID);
	}

	static setShopId(shop) {
		localStorage.setItem(SHOP_ID,shop);
	}

	static setUserTours(tours) {
		localStorage.setItem(USER_TOURS,tours);
	}

	static getShopId() {
		if(localStorage.getItem(SHOP_ID)) return localStorage.getItem(SHOP_ID);
		return SHOP_ID_DEMO;
	}

	static hasItem(item){
		return (item in localStorage)
	}

	static setPinData(data){
		localStorage.set(PIN_DATA,JSON.stringify(data))
	}
	static getPinData(){
		return JSON.parse(localStorage.getItem(PIN_DATA));
	}

	static resetAll(){
		localStorage.removeItem(PIN);
		localStorage.removeItem(TOUR_ID);
		localStorage.removeItem(SHOP_ID);
		localStorage.removeItem(USER_TOURS);
		sessionStorage.clear();
	}
}
