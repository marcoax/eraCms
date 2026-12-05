import { describe, expect, it } from 'vitest';
import { createApp, h, nextTick, ref } from 'vue';
import BaseInputColor from '../components/BaseComponent/BaseInputColor.vue';
import { initColorFields } from './color-fields';

function render(html) {
    document.body.innerHTML = `<form>${html}</form>`;
    initColorFields();
    return document.querySelector('form');
}

function colorField(value = '') {
    return `<div class="color-picker input-group"><input name="color" type="text" value="${value}" class="form-control"></div>`;
}

function submitted(form) {
    return Array.from(new FormData(form).entries());
}

function textInput() {
    return document.querySelector('input[type="text"]');
}

function nativeInput() {
    return document.querySelector('input[type="color"]');
}

function preview() {
    return document.querySelector('.color-field-preview');
}

async function enter(input, value) {
    input.value = value;
    input.dispatchEvent(new Event('input'));
    await nextTick();
}

async function leave(input) {
    input.dispatchEvent(new Event('change'));
    await nextTick();
}

describe('admin color fields', () => {
    it('submits the initial value once and keeps text, native input and preview on it', () => {
        const form = render(colorField('#3b486c'));

        expect(submitted(form)).toEqual([['color', '#3b486c']]);
        expect(textInput().value).toBe('#3b486c');
        expect(nativeInput().value).toBe('#3b486c');
        expect(preview().style.backgroundColor).not.toBe('');
    });

    it('can stay empty', async () => {
        const form = render(colorField('#3b486c'));

        await enter(textInput(), '');

        expect(submitted(form)).toEqual([['color', '']]);
        expect(preview().style.backgroundColor).toBe('');
    });

    it('submits a typed hex and syncs the native input, expanding the short form', async () => {
        const form = render(colorField());

        await enter(textInput(), '#F0a');

        expect(submitted(form)).toEqual([['color', '#F0a']]);
        expect(nativeInput().value).toBe('#ff00aa');
    });

    it('submits a picked color and shows it in the text input', async () => {
        const form = render(colorField('#121212'));

        await enter(nativeInput(), '#0dec89');

        expect(submitted(form)).toEqual([['color', '#0dec89']]);
        expect(textInput().value).toBe('#0dec89');
    });

    it('keeps the last valid value while the typed one is not a hex color, then restores it on leave', async () => {
        const form = render(colorField('#121212'));

        await enter(textInput(), '#12x');

        expect(submitted(form)).toEqual([['color', '#121212']]);
        expect(textInput().classList.contains('is-invalid')).toBe(true);
        expect(nativeInput().value).toBe('#121212');

        await leave(textInput());

        expect(textInput().value).toBe('#121212');
        expect(textInput().classList.contains('is-invalid')).toBe(false);
    });

    it('clears an invalid draft and the submitted value without submitting the form', async () => {
        const form = render(colorField('#121212'));
        let submissions = 0;
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            submissions++;
        });
        await enter(textInput(), '#invalid');

        form.querySelector('button').click();
        await nextTick();

        expect(submitted(form)).toEqual([['color', '']]);
        expect(textInput().value).toBe('');
        expect(textInput().classList.contains('is-invalid')).toBe(false);
        expect(preview().style.backgroundColor).toBe('');
        expect(nativeInput().value).toBe('#000000');
        expect(submissions).toBe(0);
    });

    it('can disable clearing for a Blade field', () => {
        const form = render(colorField('#123456').replace('name="color"', 'name="color" data-clearable="false"'));

        expect(form.querySelector('button')).toBeNull();
        expect(submitted(form)).toEqual([['color', '#123456']]);
    });

    it('leaves inputs outside a color picker alone', () => {
        const form = render('<input name="title" type="text" value="#fff">');

        expect(submitted(form)).toEqual([['title', '#fff']]);
        expect(nativeInput()).toBeNull();
    });
});

describe('modal color field', () => {
    it('binds the value through v-model without submitting a named field', async () => {
        document.body.innerHTML = '<div id="modal"></div>';
        const color = ref('#ec0d0d');
        createApp({
            render: () => h(BaseInputColor, {
                modelValue: color.value,
                'onUpdate:modelValue': (value) => { color.value = value; },
                label: 'Color',
            }),
        }).mount('#modal');

        expect(textInput().value).toBe('#ec0d0d');
        expect(document.querySelector('input[name]')).toBeNull();

        await enter(nativeInput(), '#000000');
        expect(color.value).toBe('#000000');

        color.value = '#0dec89';
        await nextTick();
        expect(textInput().value).toBe('#0dec89');
        expect(nativeInput().value).toBe('#0dec89');

        document.querySelector('button').click();
        await nextTick();
        expect(color.value).toBe('');
        expect(textInput().value).toBe('');
        expect(preview().style.backgroundColor).toBe('');
    });
});
