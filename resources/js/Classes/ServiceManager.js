import NetworkManager from './NetworkManager';
import LocalStorageManager from './LocalStorageManager';
const networkManager = new NetworkManager();

export default class ServiceManager {
	/**
	 * This method returns the cities for the wildcard PIN.
	 *
	 * @return {Promise}
	 */
	getCities() {

		let apiUrl = window.apiPath + '/api/v3/services/cities';
		return new Promise(function (resolve, reject) {
			networkManager.request({
				method: 'post',
				url: apiUrl,
				data: {
					'lang': LocalStorageManager.getLocale()
				}
			})
				.then((response) => resolve(response.data.data))
				.catch((error) => reject(error));
		});
	}
}
