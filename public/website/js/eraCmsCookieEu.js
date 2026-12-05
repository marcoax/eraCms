function MaCookieEu(el, options) {
	var base = this;
	var cookieName;
	var boxElement = document.getElementById('cookie-notice');
	base.el = el;
	base.options = Object.assign({}, MaCookieEu.defaultOptions, options);
	cookieName = base.options.cookie_name;
	var secure = base.options.secure;

	base.init = function() {
		// Show the cookie box
		boxElement.style.display = 'block';
		boxElement.style.opacity = 0;
		fadeIn(boxElement);

		document.getElementById('cookie-accept').addEventListener('click', function(e) {
			e.preventDefault();
			setCookie(cookieName, '1', 1000, secure);
			fadeOut(boxElement);
		});

		if (base.options.delete_cookie) {
			base.deleteCookie();
		}
	};

	base.deleteCookie = function() {
		deleteCookie(cookieName);
		console.log('deleted');
	};

	base.init();
}

MaCookieEu.defaultOptions = {
	position: 'bottom',
	background: '#52565a',
	cookie_name: 'ma_eu',
	delete_cookie: false,
	secure: false
};

// Utility functions
function fadeIn(el) {
	el.style.opacity = 0;
	el.style.display = 'block';
	let last = +new Date();
	let tick = function() {
		el.style.opacity = +el.style.opacity + (new Date() - last) / 400;
		last = +new Date();

		if (+el.style.opacity < 1) {
			requestAnimationFrame(tick);
		}
	};
	tick();
}

function fadeOut(el) {
	el.style.opacity = 1;
	let last = +new Date();
	let tick = function() {
		el.style.opacity = +el.style.opacity - (new Date() - last) / 400;
		last = +new Date();

		if (+el.style.opacity > 0) {
			requestAnimationFrame(tick);
		} else {
			el.style.display = 'none';
		}
	};
	tick();
}

function setCookie(name, value, days, secure) {
	let expires = '';
	if (days) {
		let date = new Date();
		date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
		expires = '; expires=' + date.toUTCString();
	}
	let secureFlag = secure ? '; Secure' : '';
	document.cookie = name + '=' + (value || '') + expires + '; Path=/' + secureFlag;
}

function deleteCookie(name) {
	document.cookie = name + '=; Max-Age=0; path=/;';
}
