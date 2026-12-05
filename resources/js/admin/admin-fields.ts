import { createApp, type Component, type Plugin } from 'vue';
import { initMultiselectFields } from './multiselect-fields';
import { initDateFields } from './date-fields';
import { initColorFields } from './color-fields';
import { initSingleUploadFields } from './single-upload-fields';
import { initMediaUploadField } from './media-upload-field';
import { initMediaGalleries } from './media-gallery';
import { initCropperFields } from './cropper-fields';
import { initMapFields } from './map-fields';

type RootApp = {
    plugins: Plugin[];
    /** Components Blade writes as custom elements (e.g. `modal-edit-button`) in HTML injected later. */
    elementComponents: Record<string, Component>;
    /** The actual root registration, used only to diagnose components outside the fragment bridge. */
    rootComponents?: Record<string, Component>;
};

const enhancedElements = new WeakSet<Element>();
const fieldCleanups = new WeakMap<Element, (() => void)[]>();

/** Owns a field resource until its fragment is replaced; the owner must remain in the fragment DOM. */
export function registerAdminFieldCleanup(element: Element, cleanup: () => void): void {
    const cleanups = fieldCleanups.get(element) ?? [];
    cleanups.push(cleanup);
    fieldCleanups.set(element, cleanups);
}

/** Releases admin field resources before removing injected HTML; safe to call more than once. */
export function cleanupAdminFields(root: ParentNode): void {
    const elements = [...(root instanceof Element ? [root] : []), ...root.querySelectorAll('*')];
    elements.reverse().forEach((element) => {
        const cleanups = fieldCleanups.get(element);
        fieldCleanups.delete(element);
        enhancedElements.delete(element);
        cleanups?.forEach(cleanup => cleanup());
    });
}
let rootApp: RootApp = { plugins: [], elementComponents: {} };

/** Returns the elements not enhanced yet and marks them as enhanced, so no field is enhanced twice. */
export function claimUnenhanced<T extends Element>(elements: Iterable<T>): T[] {
    return Array.from(elements).filter((element) => {
        if (enhancedElements.has(element)) {
            return false;
        }
        enhancedElements.add(element);
        return true;
    });
}

/** The `role` and `aria-*` attributes Blade gave a field, for the control that replaces it to carry on. */
export function ariaAttributes(element: Element): Record<string, string> {
    return Object.fromEntries(
        Array.from(element.attributes)
            .filter((attribute) => attribute.name === 'role' || attribute.name.startsWith('aria-'))
            .map((attribute) => [attribute.name, attribute.value]),
    );
}

/**
 * Registers the plugins and element components of the root app, so components mounted inside injected HTML
 * share its i18n and, above all, its pinia instance: a modal button there must reach the store the page's
 * modal reads.
 */
export function shareRootApp(app: RootApp): void {
    rootApp = app;
}

/** Reports unsupported customization once before a trusted Blade fragment is enhanced, without compiling it. */
export function reportUnsupportedAdminFragmentSyntax(root: ParentNode): void {
    const rootTags = new Set(Object.keys(rootApp.rootComponents ?? {}).map(name => name.replace(/([a-z0-9])([A-Z])/g, '$1-$2').toLowerCase()));
    const bridgeTags = new Set(Object.keys(rootApp.elementComponents));
    root.querySelectorAll('*').forEach((element) => {
        if (bridgeTags.has(element.localName)) {
            return;
        }
        if (rootTags.has(element.localName)) {
            console.error(`Admin fragment <${element.localName}>: root-only component is not supported in Blade fragments.`);
            return;
        }
        const directives = element.getAttributeNames().filter(name => /^(?:[:@#]|v-)/.test(name));
        if (directives.length) {
            console.error(`Admin fragment <${element.localName}>: unsupported directive ${directives.join(', ')}; Vue templates are not compiled.`);
        }
    });
}

/** Injected component props accept static strings or explicit JSON literals, never Vue expressions. */
function propsFrom(element: Element): Record<string, unknown> {
    return Object.fromEntries(Array.from(element.attributes).map((attribute) => {
        const binding = attribute.name.match(/^(?::|v-bind:)([a-z_][a-z0-9_-]*)$/i);
        if (binding) {
            try {
                return [binding[1], JSON.parse(attribute.value) as unknown];
            } catch {
                throw new Error(`Admin field <${element.localName}>: ${attribute.name} requires a JSON literal; Vue expressions are not supported.`);
            }
        }
        if (/^(?:[:@#]|v-)/.test(attribute.name)) {
            throw new Error(`Admin field <${element.localName}>: unsupported directive ${attribute.name}; use static attributes or JSON-literal :prop / v-bind:prop bindings.`);
        }
        return [attribute.name, attribute.value];
    }));
}

function mountElementComponents(root: ParentNode): void {
    Object.entries(rootApp.elementComponents).forEach(([tag, component]) => {
        claimUnenhanced(root.querySelectorAll(tag)).forEach((element) => {
            let props: Record<string, unknown>;
            try {
                props = propsFrom(element);
            } catch (error) {
                // Keep invalid component markup intact and report it without blocking other fields.
                console.error((error as Error).message);
                return;
            }
            const container = document.createElement('span');
            element.replaceWith(container);
            const app = createApp(component, props);
            rootApp.plugins.forEach((plugin) => app.use(plugin));
            app.mount(container);
            registerAdminFieldCleanup(container, () => app.unmount());
        });
    });
}

/**
 * Enhances every admin field inside `root` (selects, dates, colors, uploads, galleries, croppers, maps) and
 * mounts the Vue components written in injected HTML. Safe to call again on the same root: elements already
 * enhanced are skipped. Called once at start-up and by whatever injects admin HTML afterwards.
 */
export function enhanceAdminFields(root: ParentNode = document): void {
    initMultiselectFields(root);
    initDateFields(root);
    initColorFields(root);
    initSingleUploadFields(root);
    initMediaUploadField(root);
    initMediaGalleries(root);
    initCropperFields(root);
    initMapFields(root);
    mountElementComponents(root);
}
