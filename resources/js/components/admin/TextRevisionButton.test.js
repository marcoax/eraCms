import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue/dist/vue.esm-bundler.js';
import { createI18n } from 'vue-i18n';
import TextRevisionButton from './TextRevisionButton.vue';
import en from '../../admin/lang/en.json';
import i18n from '../../admin/i18n/i18n';

let app;
const request = vi.fn();
const submit = vi.fn(event => event.preventDefault());
const field = () => document.querySelector('#edit-form [name="title_it"]');
const button = text => [...document.querySelectorAll('button')].find(element => element.textContent.trim() === text);
const role = name => document.querySelector(`[data-role="${name}"]`);
const settle = async () => {
    await new Promise(resolve => setTimeout(resolve));
    await nextTick();
};

beforeEach(() => {
    request.mockReset();
    submit.mockClear();
    vi.stubGlobal('fetch', request);
    window._ADMIN_SERVER_PATH = '/admin';
    i18n.global.locale.value = 'en';
});
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    delete window._ADMIN_SERVER_PATH;
});

async function mount(value = 'Ciotole fate a mano') {
    document.body.innerHTML = `<div id="app"><form id="edit-form">
        <input name="title_it" value="${value}">
        <text-revision-button section="articles" field="title_it" :max-length="60" :modes="['grammar', 'improve']"></text-revision-button>
        </form></div>`;
    document.querySelector('#edit-form').addEventListener('submit', submit);
    app = createApp({ components: { TextRevisionButton } });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    await nextTick();
}

async function proposeFor(answer) {
    request.mockResolvedValue(answer);
    button('Revise text').click();
    await settle();
    button('Revise').click();
    await settle();
}

it('offers the command only while the field is filled', async () => {
    await mount('');
    expect(button('Revise text')).toBeUndefined();

    field().value = 'Ciotole';
    field().dispatchEvent(new Event('input', { bubbles: true }));
    await nextTick();
    expect(button('Revise text')).toBeDefined();

    field().value = '   ';
    field().dispatchEvent(new Event('input', { bubbles: true }));
    await nextTick();
    expect(button('Revise text')).toBeUndefined();
});

it('asks for the chosen mode and replaces the field only when the proposal is used', async () => {
    await mount();
    request.mockResolvedValue(Response.json({ status: 'OK', data: { proposal: 'Ciotole fatte a mano' } }));
    button('Revise text').click();
    await settle();
    expect(button('Use the proposal').disabled).toBe(true);

    document.querySelector('input[type="radio"][value="improve"]').click();
    await nextTick();
    button('Revise').click();
    await settle();

    expect(request).toHaveBeenCalledOnce();
    const [url, options] = request.mock.calls[0];
    expect(url).toBe('/admin/api/services/text-revision');
    expect(JSON.parse(options.body)).toEqual({ section: 'articles', field: 'title_it', mode: 'improve', text: 'Ciotole fate a mano' });
    expect(role('text-revision-original').textContent.trim()).toBe('Ciotole fate a mano');
    expect(role('text-revision-proposal').textContent.trim()).toBe('Ciotole fatte a mano');
    expect(field().value).toBe('Ciotole fate a mano');

    button('Use the proposal').click();
    await settle();

    expect(field().value).toBe('Ciotole fatte a mano');
    expect(role('text-revision-proposal')).toBeNull();
    expect(submit).not.toHaveBeenCalled();
});

it('leaves the field unchanged when the proposal is discarded', async () => {
    await mount();
    await proposeFor(Response.json({ status: 'OK', data: { proposal: 'Ciotole fatte a mano' } }));

    button('Discard').click();
    await settle();

    expect(field().value).toBe('Ciotole fate a mano');
    expect(role('text-revision-proposal')).toBeNull();
    expect(submit).not.toHaveBeenCalled();
});

it('shows the message of a failure and keeps the field and the proposal empty', async () => {
    await mount();
    await proposeFor(Response.json({ status: 'KO', msg: 'The text could not be revised: the field was not changed. Try again.', data: null }, { status: 502 }));

    expect(document.querySelector('[role="alert"]').textContent.trim()).toBe('The text could not be revised: the field was not changed. Try again.');
    expect(role('text-revision-proposal').textContent.trim()).toBe('');
    expect(button('Use the proposal').disabled).toBe(true);
    expect(field().value).toBe('Ciotole fate a mano');
});

async function mountWysiwyg(value) {
    document.body.innerHTML = `<div id="app"><form id="edit-form">
        <textarea name="description_it" class="wysiwyg">${value.replaceAll('&', '&amp;').replaceAll('<', '&lt;')}</textarea>
        <text-revision-button section="articles" field="description_it" :max-length="2000" :html="true" :modes="['grammar']"></text-revision-button>
        </form></div>`;
    document.querySelector('#edit-form').addEventListener('submit', submit);
    app = createApp({ components: { TextRevisionButton } });
    app.use(createI18n({ legacy: false, locale: 'en', messages: { en } }));
    app.mount('#app');
    await nextTick();
}

it('offers the command on a wysiwyg only while it has text besides its markup', async () => {
    await mountWysiwyg('<p>&nbsp;</p><p><img src="/media/a.jpg"></p>');
    expect(button('Revise text')).toBeUndefined();

    const editor = document.querySelector('[name="description_it"]');
    editor.value = '<p>Ciotole</p>';
    editor.dispatchEvent(new Event('admin-editor-input', { bubbles: true }));
    await nextTick();
    expect(button('Revise text')).toBeDefined();
});

it('shows a wysiwyg formatted and writes the accepted markup to the editor', async () => {
    const original = '<p>Ciotole <strong>fate</strong> a <a href="/uno">mano</a></p>';
    const revised = '<p>Ciotole <strong>fatte</strong> a <a href="/uno">mano</a></p>';
    await mountWysiwyg(original);
    await proposeFor(Response.json({ status: 'OK', data: { proposal: revised } }));

    expect(JSON.parse(request.mock.calls[0][1].body).text).toBe(original);
    expect(role('text-revision-original').innerHTML).toBe(original);
    expect(role('text-revision-proposal').querySelector('strong').textContent).toBe('fatte');

    button('Discard').click();
    await settle();
    expect(document.querySelector('[name="description_it"]').value).toBe(original);

    await proposeFor(Response.json({ status: 'OK', data: { proposal: revised } }));
    button('Use the proposal').click();
    await settle();
    expect(document.querySelector('[name="description_it"]').value).toBe(revised);
    expect(submit).not.toHaveBeenCalled();
});
