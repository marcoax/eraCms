import { Popover } from 'bootstrap';

import validateCaptcha from '../features/validateCaptcha';
window.validateCaptcha = validateCaptcha;

import {initMasonry,initIsotope} from '../features/Masonry';
window.initMasonry = initMasonry;
window.initIsotope = initIsotope;

import { initSlideMenu } from '../features/slideMenu';
window.initSlideMenu = initSlideMenu;

import { initOverlayMenu } from '../features/overlayMenu';
window.initOverlayMenu = initOverlayMenu;

import { initAlertDismiss } from '../features/alertDismiss';
initAlertDismiss();

import { initCopyLink } from '../features/copyLink';
initCopyLink();

import { initNavigationToggles } from '../features/navigationToggles';
initNavigationToggles();

import { initHomeHeader } from '../features/homeHeader';
initHomeHeader();

document.querySelectorAll('[data-bs-toggle="popover"]')
	.forEach(popovers => {
		new Popover(popovers);
	});




