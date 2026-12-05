import NetworkManager from './NetworkManager';
import LocalStorageManager from './LocalStorageManager';
import ShopManager from './ShopManager';
import Localization from "./Localization";
export default class User {

    /**
     * This method is used to save user data in window.
     *
     * @param {object} data
     */
    setData(data) {
        window.user = data;
        window.app.$store.commit('SET_USER_DATA',data);
    }

    /**
     * This method is used to clear the jwt token and user data associated to window.
     */
    static clearData() {
        window.user = null;
        LocalStorageManager.removeJwtToken();
        LocalStorageManager.resetAll();
        window.app.$store.commit('SET_USER_IS_LOGGED',false);
        window.app.$store.commit('SET_USER_DATA', {});
    }


    static logOutAction(){
        User.clearData();
        window.app.$store.dispatch('fetchShopData');
        window.app.$store.dispatch('fetchAudioGuideData');
    }


    /**
     * This method is used to get the user data.
     *
     * @return {Promise}
     */
    getData() {
        let networkManager = new NetworkManager();

        return new Promise((resolve) => {
                let networkParams = {
                    method: 'post',
                    url: window.apiPath + '/api/v3/user'
                };
                networkManager.request(networkParams)
                    .then((response) => {
                        this.setData(response.data.data);
                        return resolve(response.data.data);
                    })
                    .catch((error) => {
                        return error
                });
        });
    }


    /**
     * This method is used to  register "guest user".
     *
     * @param  {object} data
     * @return {Promise}
     */
    registerGuest(data) {
        let networkManager = new NetworkManager();

        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/guestregister',
                data
            })
                .then((response) => {
                    let user_data = response.data.data;
                    // Store the JWT token.
                    LocalStorageManager.setJwtToken(user_data.jwt);
                    window.app.$store.commit('SET_USER_IS_LOGGED',true);
                    // Store user data.
                    ShopManager.setUserShopData(user_data.shop_id, user_data.tour_id, user_data.lang)
                    this.setData(user_data);
                    resolve('setup.config');
                }).catch((error) => {
                reject(error);
            });
        });
    }

    /**
     * This method is used to  register "guest user".
     *
     * @param  {object} data
     * @return {Promise}
     */
    addCredentialToGuest(data) {
        let networkManager = new NetworkManager();

        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/add_credentials_to_guest',
                data
            })
            .then(() => {
                resolve('ok');
            }).catch((error) => { reject(error)});
        });
    }
    /**
     * This method is used to  add credential to guest "".
     *
     * @param  {object} data
     * @return {Promise}
     */
    registerNewUser(data) {
        let networkManager = new NetworkManager();


        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/register',
                data
            })
            .then((response) => {
                let user_data = response.data.data;
                // Store the JWT token.
                LocalStorageManager.setJwtToken(user_data.jwt);
                window.app.$store.commit('SET_USER_IS_LOGGED',true);
                // Store user data.
                ShopManager.setUserShopData(user_data.shop_id, user_data.tour_id, user_data.lang)
                this.setData(user_data);
                resolve('setup.config');
            }).catch((error) => {
                reject(error);
            });
        });
    }


    assignUserToShop(data) {
        let networkManager = new NetworkManager();
        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'POST',
                url: window.apiPath + '/api/v3/user/addLoggedUserToShop',
                data
            })
                .then((response) => {
                    let user_data = response.data.data;
                    // Store user data.
                    // keep the preset language
                    ShopManager.setUserShopData(user_data.shop_id, user_data.tour_id, data.lang)
                    this.setData(user_data);
                    resolve('setup.config');
                }).catch((error) => {
                reject(error);
            });
        });
    }

    /**
     * This method is used to attempt the login.
     *
     * @param  {object} data
     * @return {Promise}
     */
    login(data) {
        let networkManager = new NetworkManager();

        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/login',
                data
            })
                .then((response) => {
                    let user_data = response.data.data;
                    // Store the JWT token.
                    LocalStorageManager.setJwtToken(user_data.jwt);
                    window.app.$store.commit('SET_USER_IS_LOGGED',true);
                    // Store user data.
                    ShopManager.setUserShopData(user_data.shop_id, user_data.tour_id, user_data.lang)
                    this.setData(user_data);
                    resolve('setup.config');

                }).catch((error) => {
                reject(error);
            });
        });
    }

    /**
     * This method is used to request the reset password email.
     *
     * @param {string} email
     */
    forgotPassword(email) {

        let networkManager = new NetworkManager();

        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/forgot',
                data: {
                    email,
                    lang:Localization.getUserLocalePreference()
                }
            })
            .then((response) => resolve(response))
            .catch((error) => reject(error));
        });
    }


    /**
     * This method is used to change the password.
     *
     * @param {object}
     * @return {Promise}
     */
    changePassword(password) {
        let networkManager = new NetworkManager();

        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/changepwd',
                data: password
            })
                .then((response) => {
                    resolve(response);
                })
                .catch((error) => {
                    reject(error);
                });
        });
    }

    /**
     * This method is used to update the profile.
     *
     * @param  {object} data
     * @return {Promise}
     */
    updateProfile(data) {
        let networkManager = new NetworkManager();
        return new Promise((resolve, reject) => {
            networkManager.request({
                method: 'post',
                url: window.apiPath + '/api/v3/user/update',
                data: {
                    first_name:data.first_name,
                    last_name:data.last_name,
                    unit:data.unit,
                    gender:data.gender,
                    "lang": LocalStorageManager.getLocale(),
                }
            })
                .then((response) => {
                    resolve(response);
                })
                .catch((error) => {
                    reject(error);
                });
        });
    }



    /**
     * This method is used to get the route name after successfully logged in.

     * @return {string}
     */
    getRedirectAfterLoginRoute() {

        // Handle the redirect if the user has tried to access a protected page without being logged in.
        let localStorageRedirectAfterLogin = LocalStorageManager.getRedirectAfterLoginPath();

        if (localStorageRedirectAfterLogin !== null) {
            LocalStorageManager.removeRedirectAfterLoginPath();
            return localStorageRedirectAfterLogin;
        }

        return (window.user.first_login == true) ? '/setup/password' : '/app/dashboard';
    }
}
