import { afterEach, expect, it } from 'vitest';
import { protectEditForm } from './unsaved-changes';

let tracker;
const settle = () => new Promise(resolve => setTimeout(() => setTimeout(resolve, 0), 0));

function unloadIsBlocked() {
    const event = new Event('beforeunload', { cancelable: true });
    window.dispatchEvent(event);
    return event.defaultPrevented;
}

async function protect(html, ready, beforeRead) {
    document.body.innerHTML = `<form id="edit-form">${html}</form>`;
    const form = document.getElementById('edit-form');
    tracker = await protectEditForm(form, ready, beforeRead);
    return form;
}

function type(field, value) {
    field.value = value;
    field.dispatchEvent(new Event('input', { bubbles: true }));
}

afterEach(() => {
    tracker?.stop();
    document.body.innerHTML = '';
});

it('protects changed values but not clean or reverted forms', async () => {
    const form = await protect('<input name="title" value="Chair">');
    expect(unloadIsBlocked()).toBe(false);

    type(form.elements.title, 'Table');
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    type(form.elements.title, 'Chair');
    await settle();
    expect(unloadIsBlocked()).toBe(false);
});

it('compares checkboxes, dates and multiple selections across hidden tabs', async () => {
    const form = await protect(`<input type="checkbox" name="is_active" value="1" checked>
        <div hidden><input name="date_it" value="21-10-2026">
        <select name="tags[]" multiple><option value="1" selected>A</option><option value="2">B</option></select></div>`);
    form.querySelector('option[value="2"]').selected = true;
    form.querySelector('select').dispatchEvent(new Event('change', { bubbles: true }));
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    form.querySelector('option[value="2"]').selected = false;
    form.elements.is_active.click();
    type(form.elements.date_it, '22-10-2026');
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    form.elements.is_active.click();
    type(form.elements.date_it, '21-10-2026');
    await settle();
    expect(unloadIsBlocked()).toBe(false);
});

it('tracks programmatic hidden values and dynamically added form fields', async () => {
    const form = await protect('<input type="hidden" name="image" value="old.jpg"><div id="fields"></div>');
    form.elements.image.value = 'cropped.jpg';
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    form.elements.image.value = 'old.jpg';
    document.getElementById('fields').innerHTML = '<input name="title_it" value="Titolo">';
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    document.getElementById('fields').innerHTML = '';
    await settle();
    expect(unloadIsBlocked()).toBe(false);
});

it('excludes stored FilePond ids, upload categories and persisted variant row additions and removals', async () => {
    const form = await protect(`<fieldset data-unsaved-ignore><input name="myImgType" value=""></fieldset>
        <div class="filepond--root"></div><div data-unsaved-lazy></div>`);
    form.elements.myImgType.value = '4';
    form.querySelector('.filepond--root').innerHTML = '<input type="hidden" name="Filedata" value="stored.jpg">';
    form.querySelector('[data-unsaved-lazy]').innerHTML = '<input name="variant[7][price]" value="10">';
    await settle();
    expect(unloadIsBlocked()).toBe(false);

    type(form.querySelector('[name="variant[7][price]"]'), '12');
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    form.querySelector('[data-unsaved-lazy]').innerHTML = '';
    await settle();
    expect(unloadIsBlocked()).toBe(false);
});

it('keeps pending values protected after prevented or failed asynchronous submits until a successful save', async () => {
    const form = await protect('<input name="title" value="Chair">');
    type(form.elements.title, 'Table');
    await settle();
    form.addEventListener('submit', event => event.preventDefault());
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(unloadIsBlocked()).toBe(true);
    expect(form.elements.title.value).toBe('Table');

    // An AJAX error leaves this same document and its reference intact; only success calls markSaved.
    await settle();
    expect(unloadIsBlocked()).toBe(true);
    tracker.markSaved();
    expect(unloadIsBlocked()).toBe(false);

    type(form.elements.title, 'Sofa');
    await settle();
    expect(unloadIsBlocked()).toBe(true);
});

it('allows normal form submission without an unload warning', async () => {
    const form = await protect('<input name="title" value="Chair">');
    type(form.elements.title, 'Table');
    await settle();
    expect(unloadIsBlocked()).toBe(true);

    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(unloadIsBlocked()).toBe(false);
});

it('restores protection and value tracking when a submitted document returns from the back/forward cache', async () => {
    const form = await protect('<input name="title" value="Chair">');
    type(form.elements.title, 'Table');
    expect(unloadIsBlocked()).toBe(true);

    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(unloadIsBlocked()).toBe(false);
    type(form.elements.title, 'Chair');
    type(form.elements.title, 'Table');
    await settle();
    expect(unloadIsBlocked()).toBe(false);
    window.dispatchEvent(Object.assign(new Event('pageshow'), { persisted: false }));
    expect(unloadIsBlocked()).toBe(false);

    window.dispatchEvent(Object.assign(new Event('pageshow'), { persisted: true }));
    expect(form.elements.title.value).toBe('Table');
    expect(unloadIsBlocked()).toBe(true);
    type(form.elements.title, 'Chair');
    expect(unloadIsBlocked()).toBe(false);
    type(form.elements.title, 'Sofa');
    expect(unloadIsBlocked()).toBe(true);

    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(unloadIsBlocked()).toBe(false);
    window.dispatchEvent(Object.assign(new Event('pageshow'), { persisted: true }));
    expect(unloadIsBlocked()).toBe(true);
});

it('releases protection and observers on teardown', async () => {
    const form = await protect('<input name="title" value="Chair">');
    type(form.elements.title, 'Table');
    await settle();
    tracker.stop();
    expect(unloadIsBlocked()).toBe(false);
    window.dispatchEvent(Object.assign(new Event('pageshow'), { persisted: true }));
    expect(unloadIsBlocked()).toBe(false);

    type(form.elements.title, 'Sofa');
    await settle();
    expect(unloadIsBlocked()).toBe(false);
});

it('protects a departure immediately after an edit and does not warn immediately after a revert', async () => {
    const form = await protect('<input name="title" value="Chair">');
    type(form.elements.title, 'Table');
    expect(unloadIsBlocked()).toBe(true);

    type(form.elements.title, 'Chair');
    expect(unloadIsBlocked()).toBe(false);
});

it('protects ordinary edits while editors initialize and normalizes each editor at its own readiness', async () => {
    document.body.innerHTML = `<form><input name="title" value="Chair">
        <textarea name="summary">Original summary</textarea>
        <textarea class="wysiwyg" name="description">Raw</textarea></form>`;
    const form = document.querySelector('form');
    let resolveEditors;
    let content = 'Raw';
    const pending = protectEditForm(form, new Promise(resolve => { resolveEditors = resolve; }), () => {
        form.elements.description.value = content;
    });
    type(form.elements.title, 'Table');
    type(form.elements.summary, 'Edited summary');
    const blockedWhilePending = unloadIsBlocked();

    content = '<p>Raw</p>';
    form.elements.description.dispatchEvent(new Event('admin-editor-ready', { bubbles: true }));
    resolveEditors();
    tracker = await pending;
    expect(blockedWhilePending).toBe(true);
    expect(unloadIsBlocked()).toBe(true);

    type(form.elements.title, 'Chair');
    expect(unloadIsBlocked()).toBe(true);
    type(form.elements.summary, 'Original summary');
    expect(unloadIsBlocked()).toBe(false);

    content = '<p>Edited</p>';
    form.elements.description.dispatchEvent(new Event('admin-editor-input', { bubbles: true }));
    expect(unloadIsBlocked()).toBe(true);
});

it('keeps ordinary edits protected when pending editor initialization fails', async () => {
    document.body.innerHTML = '<form><input name="title" value="Chair"></form>';
    const form = document.querySelector('form');
    let rejectEditors;
    const pending = protectEditForm(form, new Promise((resolve, reject) => { rejectEditors = reject; }));
    type(form.elements.title, 'Table');
    const blockedWhilePending = unloadIsBlocked();
    rejectEditors(new Error('Editor unavailable'));
    tracker = await pending;
    expect(blockedWhilePending).toBe(true);
    expect(unloadIsBlocked()).toBe(true);

    type(form.elements.title, 'Chair');
    expect(unloadIsBlocked()).toBe(false);
});

it('keeps textarea edits made during failed editor initialization instead of normalizing them away', async () => {
    document.body.innerHTML = '<form><textarea class="wysiwyg" name="description">Raw</textarea></form>';
    const form = document.querySelector('form');
    let rejectEditors;
    const pending = protectEditForm(form, new Promise((resolve, reject) => { rejectEditors = reject; }));
    type(form.elements.description, 'Edited fallback');

    rejectEditors(new Error('Editor unavailable'));
    tracker = await pending;
    expect(unloadIsBlocked()).toBe(true);

    type(form.elements.description, 'Raw');
    expect(unloadIsBlocked()).toBe(false);
});

it('does not install a late guard after its page has been disposed during editor initialization', async () => {
    document.body.innerHTML = '<form><input name="title" value="Chair"></form>';
    const form = document.querySelector('form');
    const controller = new AbortController();
    let resolveEditors;
    const pending = protectEditForm(form, new Promise(resolve => { resolveEditors = resolve; }), undefined, controller.signal);
    controller.abort();
    resolveEditors();
    tracker = await pending;

    type(form.elements.title, 'Table');
    await settle();
    expect(unloadIsBlocked()).toBe(false);
});
