import LocalStorageManager from './LocalStorageManager';
import { request } from '../features/http-common';

export default class NetworkManager {
	/**
     * This method is used to set HTTP headers.
     */
	httpClient({ url, method = 'GET', data, params }) {
		const jwtToken = LocalStorageManager.getJwtToken();
		return request(url, {
			method, data, params,
			headers: jwtToken ? { Authorization: 'Bearer ' + jwtToken } : {},
		});
	}

	/**
     * This method is used to perform post request.
     *
     * @param  {object} data
     *
     * @return {Promise}
     */
	request(data) {
		return new Promise((resolve, reject) => {
			this.httpClient(data)
				.then(function (response) {
					return resolve(response);
				})
				.catch(function (error) {
					console.log({error: error.response});

					/*// Save the redirect after path if the user is tring to access reserved route without login.

                    if(error.response.status == 401 && url.length == 2) {
                        LocalStorageManager.setRedirectAfterLoginPath('/'+ url[1]);
                }
                */



					// Handle the error status 400.
					// if  token is  invalid
					if(error.response.status == 401) {
						alert(error.response.data?.message);
					}


					if(error.response.status == 422) {

						return reject(error.response);
					}

					return reject(error);
				});
		});
	}

	performLogout(){







	}
}
