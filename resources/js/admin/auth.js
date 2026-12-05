import '@fortawesome/fontawesome-free/css/all.css';
import { createApp } from 'vue/dist/vue.esm-bundler.js';
import BasePassword from '../components/BaseComponent/BasePassword.vue';
import { initAlertDismiss } from '../features/alertDismiss';
import { initSubmitLoading } from '../features/submitLoading';

const app = createApp({});
app.component('BasePassword', BasePassword);
app.mount('#app');
document.querySelector('#app [autofocus]')?.focus();
initAlertDismiss();
initSubmitLoading();
