import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, defineStore } from 'pinia';
import { createApp, defineComponent, h, nextTick, onUnmounted, ref } from 'vue';
import { cleanupAdminFields, enhanceAdminFields, shareRootApp } from './admin-fields';
import { refreshMediaGallery } from './media-gallery';
import CopyableInputComponent from '../components/admin/CopyableInputComponent.vue';
import AdminListBlade from '../components/admin/AdminListBlade.vue';
import i18n from './i18n/i18n';
import { notify } from '../components/composable/useNotifier';

vi.mock('../components/composable/useNotifier', () => ({ notify: vi.fn(), notifyError: vi.fn() }));

// SortableJS needs pointer events happy-dom cannot reproduce: count the galleries made sortable instead.
const useDraggable = vi.fn();
vi.mock('vue-draggable-plus', () => ({ useDraggable: (...args) => useDraggable(...args) }));

// The real button fetches the media and opens the modal. The probe keeps the part under test:
// a component mounted in injected HTML writes to the store of the root app's pinia.
const useProbeStore = defineStore('probe', { state: () => ({ openedItem: '' }) });
const ProbeEditButton = defineComponent({
    props: { itemId: { type: String, required: true } },
    setup(props) {
        const store = useProbeStore();
        return () => h('a', { class: 'probe-edit', onClick: () => { store.openedItem = props.itemId; } });
    },
});

let rootPinia;

beforeEach(() => {
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    rootPinia = createPinia();
    shareRootApp({ plugins: [rootPinia], elementComponents: { 'modal-edit-button': ProbeEditButton } });
});

afterEach(() => {
    cleanupAdminFields(document);
    document.body.innerHTML = '';
    useDraggable.mockClear();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    vi.clearAllMocks();
});

function fields() {
    return `<form>
        <div class="color-picker"><input name="color" type="text" value="#ff0000"></div>
        <input name="published_at" data-admin-date data-config='{"dateFormat":"d-m-Y"}' value="01-02-2026">
        <select name="tags[]" class="selectizemulti" multiple><option value="1" selected>One</option></select>
        <ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images"><li id="box_media_1">one</li></ul>
    </form>`;
}

function enhancedCounts() {
    return {
        colors: document.querySelectorAll('input[type="color"]').length,
        calendars: document.querySelectorAll('.flatpickr-calendar').length,
        multiselects: document.querySelectorAll('[data-slot="multiselect"]').length,
        sortableGalleries: useDraggable.mock.calls.length,
    };
}

describe('AdminListBlade unsupported customization', () => {
    it('reports root-only components and directives once per fragment without mounting them or blocking valid siblings', async () => {
        const report = vi.spyOn(console, 'error').mockImplementation(() => {});
        const dangerous = vi.fn();
        vi.stubGlobal('dangerous', dangerous);
        const rootOnlyMounted = vi.fn();
        const RootOnly = defineComponent({
            setup() {
                rootOnlyMounted();
                return () => h('strong', 'Root-only component');
            },
        });
        shareRootApp({
            plugins: [rootPinia],
            rootComponents: { AdminTooltip: RootOnly, ClearableInputComponent: RootOnly, ModalEditButton: ProbeEditButton },
            elementComponents: { 'modal-edit-button': ProbeEditButton },
        });
        const html = ref('');
        const host = document.createElement('div');
        document.body.append(host);
        const app = createApp({ setup: () => () => h(AdminListBlade, { html: html.value }) });
        app.mount(host);
        try {
            for (let index = 0; index < 3; index++) {
                html.value = `<admin-tooltip content="private-${index}"></admin-tooltip>
                    <clearable-input-component input-text="private-${index}"></clearable-input-component>
                    <button @click="dangerous('private-${index}')">Unsupported native event</button>
                    <client-widget v-if="private-${index}"></client-widget>
                    <modal-edit-button @click="dangerous('private-${index}')"></modal-edit-button>
                    <modal-edit-button item-id="${index}"></modal-edit-button>
                    <button data-client="private-${index}" aria-label="Native" title="Native">Native</button>
                    <client-chart data-client="private-${index}" aria-label="Chart"></client-chart>
                    <input value="{{ dangerous() }}">`;
                await nextTick();
                enhanceAdminFields(host);
                enhanceAdminFields(host);

                expect(report).toHaveBeenCalledTimes((index + 1) * 5);
                const messages = report.mock.calls.slice(index * 5).map(([message]) => message);
                expect(messages).toEqual(expect.arrayContaining([
                    'Admin fragment <admin-tooltip>: root-only component is not supported in Blade fragments.',
                    'Admin fragment <clearable-input-component>: root-only component is not supported in Blade fragments.',
                    'Admin fragment <button>: unsupported directive @click; Vue templates are not compiled.',
                    'Admin fragment <client-widget>: unsupported directive v-if; Vue templates are not compiled.',
                    expect.stringContaining('Admin field <modal-edit-button>: unsupported directive @click;'),
                ]));
                expect(messages.join(' ')).not.toContain('private-');
                expect(rootOnlyMounted).not.toHaveBeenCalled();
                expect(host.querySelectorAll('.probe-edit')).toHaveLength(1);
                host.querySelector('.probe-edit').click();
                expect(useProbeStore(rootPinia).openedItem).toBe(String(index));
                host.querySelector('button').click();
                expect(dangerous).not.toHaveBeenCalled();
                expect(host.querySelector('admin-tooltip')).not.toBeNull();
                expect(host.querySelector('clearable-input-component')).not.toBeNull();
                expect(host.querySelector('client-chart')).not.toBeNull();
                expect(host.querySelector('input').value).toBe('{{ dangerous() }}');
            }
        } finally {
            app.unmount();
        }
        cleanupAdminFields(host);
        expect(report).toHaveBeenCalledTimes(15);
    });
});

describe('enhanceAdminFields', () => {
    it('keeps real readonly input text literal and copyable through repeated replacement', async () => {
        i18n.global.locale.value = 'en';
        shareRootApp({ plugins: [i18n, rootPinia], elementComponents: { 'copyable-input-component': CopyableInputComponent } });
        const execCommand = vi.fn(() => true);
        Object.defineProperty(document, 'execCommand', { configurable: true, value: execCommand });
        const fragment = document.createElement('div');
        document.body.append(fragment);
        try {
            for (let index = 0; index < 3; index++) {
                fragment.innerHTML = `<copyable-input-component id="Example_title_1" :readonly="true" name="title[]"
                    data-list-value="Example_1" data-list-name="title" input-text="Literal {{ dangerous() }} &amp; text"
                    btn-class="installer-copy" class="installer-control" aria-label="Installer title"></copyable-input-component>`;

                enhanceAdminFields(fragment);
                enhanceAdminFields(fragment);
                await nextTick();

                const input = fragment.querySelector('input');
                expect(input.readOnly).toBe(true);
                expect(input.value).toBe('Literal {{ dangerous() }} & text');
                expect(input.id).toBe('Example_title_1');
                expect(input.name).toBe('title[]');
                expect(input.dataset.listValue).toBe('Example_1');
                expect(input.dataset.listName).toBe('title');
                expect(input.classList.contains('installer-control')).toBe(true);
                expect(input.getAttribute('aria-label')).toBe('Installer title');
                const button = fragment.querySelector('button[aria-label="Copy content to clipboard"]');
                expect(button.classList.contains('installer-copy')).toBe(true);
                button.click();
                expect(execCommand).toHaveBeenCalledTimes(index + 1);
                expect(execCommand).toHaveBeenLastCalledWith('copy');
                expect(notify).toHaveBeenLastCalledWith('Text copied: Literal {{ dangerous() }} & text');
                cleanupAdminFields(fragment);
                cleanupAdminFields(fragment);
                expect(fragment.querySelector('input')).toBeNull();
            }
        } finally {
            delete document.execCommand;
        }
    });
    it('mounts a CopyableInputComponent without optional input attributes', () => {
        shareRootApp({ plugins: [i18n], elementComponents: { 'copyable-input-component': CopyableInputComponent } });
        document.body.innerHTML = '<copyable-input-component name="title"></copyable-input-component>';

        enhanceAdminFields();

        const input = document.querySelector('input[name="title"]');
        expect(input.value).toBe('');
        expect(input.readOnly).toBe(false);
        for (const attribute of ['id', 'data-list-value', 'data-list-name']) {
            expect(input.hasAttribute(attribute)).toBe(false);
        }
        expect(document.querySelector('button').classList.contains('input-group-text')).toBe(true);
    });

    it('passes JSON-literal bindings as typed props while leaving static attributes as strings', () => {
        const LiteralProps = defineComponent({
            props: {
                enabled: { type: Boolean, required: true },
                amount: { type: Number, required: true },
                settings: { type: Object, required: true },
                items: { type: Array, required: true },
                empty: { type: null, required: true },
                caption: { type: String, required: true },
            },
            setup: props => () => h('output', JSON.stringify(props)),
        });
        shareRootApp({ plugins: [], elementComponents: { 'literal-props': LiteralProps } });
        document.body.innerHTML = `<literal-props :enabled="false" v-bind:amount="12.5" :settings='{"title":"{{ dangerous() }}"}'
            v-bind:items='[1,"two",true]' :empty="null" caption="001" class="installer" data-owner="client" aria-label="Literal props"></literal-props>`;

        enhanceAdminFields();

        const output = document.querySelector('output');
        expect(JSON.parse(output.textContent)).toEqual({ enabled: false, amount: 12.5, settings: { title: '{{ dangerous() }}' }, items: [1, 'two', true], empty: null, caption: '001' });
        expect(output.className).toBe('installer');
        expect(output.dataset.owner).toBe('client');
        expect(output.getAttribute('aria-label')).toBe('Literal props');
    });

    it.each([
        [':item-id', 'dangerous()'],
        ['v-bind:item-id', 'record.id'],
        [':item-id', '{id: 3}'],
        ['v-bind', 'record'],
        [':item-id.camel', '3'],
        [':[field]', '3'],
        ['@click', 'dangerous()'],
        ['v-if', 'dangerous()'],
    ])('reports unsupported %s binding %s without evaluating it or blocking valid siblings', (attribute, value) => {
        const report = vi.spyOn(console, 'error').mockImplementation(() => {});
        const dangerous = vi.fn();
        vi.stubGlobal('dangerous', dangerous);
        document.body.innerHTML = `<modal-edit-button ${attribute}="${value}" data-installer="retained"></modal-edit-button>
            <modal-edit-button item-id="30"></modal-edit-button>`;
        const invalid = document.querySelector('modal-edit-button');

        enhanceAdminFields();
        enhanceAdminFields();

        expect(dangerous).not.toHaveBeenCalled();
        expect(report).toHaveBeenCalledTimes(1);
        expect(report.mock.calls[0][0]).toContain(`Admin field <modal-edit-button>: `);
        expect(report.mock.calls[0][0]).toContain(attribute);
        expect(document.querySelector('modal-edit-button')).toBe(invalid);
        expect(invalid.getAttribute('data-installer')).toBe('retained');
        expect(document.querySelectorAll('.probe-edit')).toHaveLength(1);
    });

    it('releases mounted components and date resources before replacing a fragment repeatedly', async () => {
        const unmounted = vi.fn();
        const Resource = defineComponent({
            setup() {
                onUnmounted(unmounted);
                return () => h('span', 'Resource');
            },
        });
        shareRootApp({ plugins: [], elementComponents: { 'resource-probe': Resource } });
        const fragment = document.createElement('div');
        document.body.append(fragment);
        for (let index = 0; index < 3; index++) {
            fragment.innerHTML = '<resource-probe></resource-probe><input name="date" data-admin-date>';
            enhanceAdminFields(fragment);
            enhanceAdminFields(fragment);
            await nextTick();
            expect(document.querySelectorAll('.flatpickr-calendar')).toHaveLength(1);
            cleanupAdminFields(fragment);
            cleanupAdminFields(fragment);
            expect(document.querySelectorAll('.flatpickr-calendar')).toHaveLength(0);
            expect(unmounted).toHaveBeenCalledTimes(index + 1);
        }
    });
    it('enhances every field inside the root', async () => {
        document.body.innerHTML = fields();

        enhanceAdminFields();
        await nextTick();

        expect(enhancedCounts()).toEqual({ colors: 1, calendars: 1, multiselects: 1, sortableGalleries: 1 });
    });

    it('enhances nothing twice when called again on the same root', async () => {
        document.body.innerHTML = fields();

        enhanceAdminFields();
        enhanceAdminFields();
        await nextTick();

        expect(enhancedCounts()).toEqual({ colors: 1, calendars: 1, multiselects: 1, sortableGalleries: 1 });
    });

    it('enhances a fragment injected after start-up, leaving the rest alone', async () => {
        document.body.innerHTML = fields();
        enhanceAdminFields();
        const fragment = document.createElement('div');
        fragment.innerHTML = '<div class="color-picker"><input name="background" type="text" value=""></div>';
        document.body.append(fragment);

        enhanceAdminFields(fragment);
        await nextTick();

        expect(fragment.querySelector('input[type="color"]')).not.toBeNull();
        expect(enhancedCounts()).toEqual({ colors: 2, calendars: 1, multiselects: 1, sortableGalleries: 1 });
    });

    it('mounts the edit button of injected HTML on the root app store', async () => {
        document.body.innerHTML = '<div id="fragment"><modal-edit-button item-id="30" icon="fa-pencil-alt"></modal-edit-button></div>';

        enhanceAdminFields(document.getElementById('fragment'));
        document.querySelector('.probe-edit').click();

        expect(document.querySelector('modal-edit-button')).toBeNull();
        expect(useProbeStore(rootPinia).openedItem).toBe('30');
    });
});

describe('refreshMediaGallery', () => {
    it('leaves working edit buttons in the refreshed gallery', async () => {
        document.body.innerHTML = '<ul id="simpleGallery" data-refresh-url="/admin/api/updateHtml/products/42/images" data-sort-url="/admin/api/updateMediaSortList/products/42/images"><li id="box_media_1">old</li></ul>';
        vi.stubGlobal('fetch', vi.fn(async () => new Response(
            '<li id="box_media_30"><modal-edit-button item-id="30" icon="fa-pencil-alt"></modal-edit-button></li>',
            { headers: { 'Content-Type': 'text/html' } },
        )));

        await refreshMediaGallery('images');
        document.querySelector('#box_media_30 .probe-edit').click();

        expect(useProbeStore(rootPinia).openedItem).toBe('30');
    });
});
