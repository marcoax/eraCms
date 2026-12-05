// key: google recaptcha api key
// action: google recaptcha action identifier (contact, newsletter, comment...)
// id: id for the HtmlFormElement
export default function validateCaptcha(key, action, id) {
	let can_submit = false;
	let is_adding_captcha = false;
	let form = document.getElementById(id);
	form.addEventListener('submit', function(e){
		if (is_adding_captcha) {
			return false;
		}
		if (can_submit) {
			return true;
		}
		e.preventDefault();
		// delete previous recaptcha valeus
		document.querySelector('input[name="captcha_token"]')?.remove();
		document.querySelector('input[name="captcha_action"]')?.remove();


		// validate the form client-side
		if (form.reportValidity()) {
			is_adding_captcha = true;
			// ask recaptcha for a validation token
			grecaptcha.ready(function() {
				grecaptcha
					.execute(key, {
						action: action
					})
					.then(function(token) {
						can_submit = true;
						is_adding_captcha = false;

						let captchaToken = document.createElement('input');
						captchaToken.setAttribute('type', 'hidden');
						captchaToken.setAttribute('name', 'captcha_token');
						captchaToken.value= token;
						let captchaAction = document.createElement('input');
						captchaAction.setAttribute('type', 'hidden');
						captchaAction.setAttribute('name', 'captcha_action');
						captchaAction.value= action;

						form.appendChild(captchaToken);
						form.appendChild(captchaAction);
						form.submit();


					});
			});
		}
	});
}
