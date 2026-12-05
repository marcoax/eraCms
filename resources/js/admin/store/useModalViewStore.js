import { defineStore } from 'pinia';
import {computed,reactive} from 'vue';
import { adminRequest } from '../admin-request';
import { attachedMediaUrl } from '../admin-globals';
import { fieldsOfTab } from '../record-fields';

import i18n from '../i18n/i18n';

export const useModalViewStore = defineStore('modalView',  () => {
	const state = reactive({
		title:'',
		config:{},
		modalConfig:{},
		model:'',
		section:'',
		attachedToRecord:'',
		relationModelId:'',
		open:false,
		processing:false,
		mode:'create',
		locale:i18n.global.locale.value,
		userLocale:i18n.global.locale.value,
		locales:i18n.global.availableLocales.filter(lang => lang!==i18n.global.locale.value),
		availableLocales:i18n.global.availableLocales,
		// 'content', 'seo' or the `context` of a configured tab; every opening starts again from 'content'.
		tab:'content',
		owner:''
	});
	/**
	 * The mounted modals by name, each with the function that loads its section into the store.
	 * The page modal answers the buttons that name none; a standby modal only the ones naming it.
	 */
	const modals = new Map();
	let pageModal = '';

	const registerModal = (name, configure, standby = false) => {
		modals.set(name, configure);
		if (standby) return;
		pageModal = name;
		activateModal(name);
	};

    /** Unregister a mounted modal without disturbing another active owner. */
    const unregisterModal = (name) => {
        modals.delete(name);
        if (pageModal === name) pageModal = '';
        if (state.owner === name) {
            state.open = false;
            state.processing = false;
            state.owner = '';
        }
    };

	/** Loads the named modal's section into the store and lets that modal alone render the form. */
	const activateModal = (name = '') => {
		const target = name || pageModal;
		if (!modals.has(target)) return;
		modals.get(target)();
        if (state.owner !== target) state.processing = false;
		state.owner = target;
	};
	const form = reactive({
		item:{},
		errors:{},
		// Upload preview URLs survive field remounts; only item is submitted to the server.
		uploadedFileUrls:{}
	});
	/**
	 * The quick-edit endpoint for the model; it names the section, which the server requires
	 * to apply that section's roles. An Attached Media goes through its record instead.
	 */
	const crudUrl = (action, id = '') => {
		if (state.attachedToRecord) return attachedMediaUrl(state.attachedToRecord, id);
		const url = `${window._ADMIN_SERVER_PATH}/api/${action}/${state.model}${id ? `/${id}` : ''}`;
		return `${url}?section=${encodeURIComponent(state.section)}`;
	};

	/** Leaves failures to the modal, which shows validation errors on their fields. */
	const sendData = async () => {
        const owner = state.owner;
		state.processing = true;
		try {
			return await adminRequest({
				method: 'POST',
				url: form.item.id ? crudUrl('update', form.item.id) : crudUrl('create'),
				data: form.item,
				notifyError: false,
			});
		} finally {
			if (state.owner === owner) state.processing = false;
		}
	};

	/**
	 * Loads a record into the form and opens the modal on it: `edit` keeps the record, `copy` loads its duplicate.
	 * `modal` names the modal to open it in, the page modal by default.
	 */
	const openRecord = async (mode, id, modal = '') => {
		activateModal(modal);
        const owner = state.owner;
		state.processing = true;
		try {
			const result = await adminRequest({ url: crudUrl(mode === 'copy' ? 'duplicate' : 'edit', id), method: mode === 'copy' ? 'POST' : 'GET' });
			if (result.ok && state.owner === owner) {
				form.item = result.data;
				fillEmptyWysiwygFields();
				openModal(mode, modal);
			}
			return result;
		} finally {
			if (state.owner === owner) state.processing = false;
		}
	};

	/** CKEditor needs a string, so empty wysiwyg values become '' in every locale. */
	const fillEmptyWysiwygFields = () => {
		Object.keys(state.config).forEach((key) => {
			if (state.config[key]?.cssClass !== 'wysiwyg') return;
			if (form.item[key] === null) form.item[key] = '';
			state.availableLocales.forEach((locale) => {
				if (form.item[`${key}_${locale}`] == null) form.item[`${key}_${locale}`] = '';
			});
		});
	};

	const openModal=(mode, modal = '') =>{
		activateModal(modal);
		setDefault()
		form.uploadedFileUrls = {};
		state.mode=mode;
		if(mode==='create') {
			initData();
		}
		clearErrors();
		state.open=true;
	};

	/**
	 *  this method is used to clear form errors
	 * @returns {{}}
	 */
	const clearErrors= () => form.errors={};
	/**
	 *  this method is used to restore default Params when reload modal
	 * @returns {{}}
	 */
	const setDefault = () => {
		state.tab = 'content';
		setLocale(state.userLocale)
	};

	/**
	 * This method is used to  reset the modal form data
	 * @returns {string}
	 */
	const initData = () => {
		form.item={};
		Object.keys(state.config).forEach((key) => {
			if(key!=='id'){
				if(state.config[key]?.type==='relation' && state.config[key]?.multiple===1){
					form.item[key]=state.config[key]?.default_value || [];// set empty array for multi tag
				}
				else if(key==='model_id'){
					form.item[key]=state.relationModelId
				}
				else form.item[key]=state.config[key]?.default_value??'';// set empty value for ckeditor
			}
		});
	};

	/**
	 * The section's configured tabs that hold a field on the open record, the fields BaseForm draws in them (fieldsOfTab).
	 * The server applies the same rule on the edit form (AdminSectionConfig::tabsFor()).
	 */
	const configuredTabs = computed(() => {
		const tabs = state.modalConfig?.tabs ?? [];
		const contexts = tabs.map(tab => tab.context);

		return tabs.filter(tab => Object.keys(fieldsOfTab(state.config, contexts, tab.context, form.item?.id)).length > 0);
	});

	const modalTitle = computed(() => {
		let title = `${state.mode.toUpperCase()} -  ${state.title}`;
		if(form.item?.title) title+=': '+form.item.title;
		return title;
	});
	const setLocale = (locale) =>{
		state.locale=locale;
	};

	return { sendData,state,form,openRecord,modalTitle,openModal,setLocale,registerModal,unregisterModal,configuredTabs};
});


