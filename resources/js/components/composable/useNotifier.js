import { createApp, reactive } from 'vue';
import { toast } from 'vue-sonner';
import NotifierHost from '../admin/NotifierHost.vue';

const dialog = reactive({
	open: false,
	title: '',
	html: '',
	text: '',
	type: null,
	confirmLabel: '',
	cancelLabel: null,
	destructive: false,
});

let resolveDialog = null;
let hostMounted = false;

/** The host (toaster + dialog) lives outside any page app, so the website and the admin share it. */
const mountHost = () => {
	if (hostMounted) {
		return;
	}
	hostMounted = true;

	const element = document.createElement('div');
	document.body.appendChild(element);
	createApp(NotifierHost, { dialog, onSettle: (isConfirmed) => settleDialog(isConfirmed) }).mount(element);
};

const settleDialog = (isConfirmed) => {
	dialog.open = false;
	resolveDialog?.({ isConfirmed, isDenied: false, isDismissed: !isConfirmed });
	resolveDialog = null;
};

const openDialog = (options) => {
	mountHost();
	// A newer dialog dismisses the one still waiting, as SweetAlert2 did.
	settleDialog(false);

	Object.assign(dialog, { title: '', type: null, html: '', text: '', cancelLabel: null, destructive: false, ...options, open: true });
	return new Promise((resolve) => {
		resolveDialog = resolve;
	});
};

const showToast = (message, type) => {
	mountHost();
	const kind = message?.type ?? type;
	const show = typeof toast[kind] === 'function' ? toast[kind] : toast;
	show(String(message?.text ?? message?.message ?? message ?? ''));
};

/**
 *  this method is used to notify and alert message
 * @param message
 * @param type
 * @param confirmButtonText caller-translated close label
 */
const notifyAlert = (message, type = 'success',confirmButtonText) => {
	openDialog({
		type: message?.type ?? type,
		text: String(message?.text ?? message?.message ?? message ?? ''),
		confirmLabel: confirmButtonText,
	});
};

/**
 * this method is used to notify a toast message
 * @param message
 * @param type
 */
const notify = (message,type='success') => {
	showToast(message, type);
};
/**
 * this method is used to notify a toast error message
 * @param message
 * @param type
 */
const notifyError = (message,type='error') => {
	showToast(message, type);
};

/**
 *  generic confirm message window
 * @param title
 * @param msgHtml
 * @param btn_yes caller-translated confirm label
 * @param btn_no caller-translated cancel label
 * @param {{text?: string, destructive?: boolean}} options plain text shown instead of the html; a destructive confirm button
 * @returns {Promise<{isConfirmed: boolean}>}
 */
const notifyConfirm = (title,msgHtml,btn_yes,btn_no,options={}) => {
	return openDialog({
		title: title,
		html: msgHtml,
		confirmLabel: btn_yes,
		cancelLabel: btn_no,
		...options,
	});
};

/**
 * This method is used to notify a message from api request
 * @param message
 * @param type
 */
const apiNotifier = (message, type) => {

	if (type == 'error') {
		notifyError(message?.response?.data?.message || message?.message || message);
	}
	else{
		notify(message);
	}
};

export {notify,notifyError,apiNotifier,notifyAlert,notifyConfirm};
