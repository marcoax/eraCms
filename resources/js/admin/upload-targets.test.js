import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { uploadTarget } from './upload-targets';

beforeEach(() => {
    vi.stubGlobal('_ADMIN_SERVER_PATH', '/admin');
    document.head.innerHTML = '<meta name="csrf-token" content="meta-token">';
    document.body.innerHTML = `<form>
        <input type="hidden" name="_token" value="form-token">
        <select name="myImgType"><option value=""></option><option value="7">Gallery</option></select>
    </form>`;
});

afterEach(() => {
    document.head.innerHTML = '';
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
});

const form = () => document.querySelector('form');

describe('admin upload targets', () => {
    it('posts a single upload to its record under the section and reads the stored filename', () => {
        const target = uploadTarget('single', { form: form(), model: 'Example', recordId: '42', key: 'doc', section: 'custom resources' });
        form().querySelector('[name="myImgType"]').value = '7';

        expect(target.url).toBe('/admin/api/uploadifiveSingle/Example/42?section=custom%20resources');
        expect(target.fields()).toEqual({ myImgType: '7', key: 'doc', _token: 'form-token' });
        expect(target.serverId({ status: 'OK', data: { fullName: 'stored.png' } })).toBe('stored.png');
        expect(target.serverId({ status: 'OK', data: {} })).toBe('');
    });

    it('posts a media upload with the record and reads the uploaded media type', () => {
        const target = uploadTarget('media', { form: form(), recordId: '42', section: 'products' });
        form().querySelector('[name="myImgType"]').value = '7';

        expect(target.url).toBe('/admin/api/uploadifiveMedia/products/42');
        expect(target.fields()).toEqual({ myImgType: '7', _token: 'form-token' });
        expect(target.serverId({ status: 'OK', data: 'docs' })).toBe('docs');
        expect(target.serverId({ status: 'OK', data: {} })).toBe('');
    });

    it('posts a Media Library upload with the page token and reads the new media id', () => {
        const target = uploadTarget('library');

        expect(target.url).toBe('/admin/api/filemanager/upload');
        expect(target.fields()).toEqual({ _token: 'meta-token' });
        expect(target.serverId({ status: 'OK', data: 'images', id: 17 })).toBe('17');
        expect(target.serverId({ status: 'OK', data: 'images' })).toBe('');
    });

    it('posts a single upload of a record not saved yet to its model', () => {
        expect(uploadTarget('single', { form: form(), model: 'Example', key: 'doc', section: 'examples' }).url)
            .toBe('/admin/api/uploadifiveSingle/Example?section=examples');
    });

    it('reads the form values at upload time, not when the target is built', () => {
        const target = uploadTarget('single', { form: form(), model: 'Example', recordId: '42', key: 'doc', section: 'examples' });
        form().querySelector('[name="_token"]').value = 'new-token';

        expect(target.fields()._token).toBe('new-token');
    });

    it('posts a quick modal upload to its record field under the section with the page token and reads the stored filename', () => {
        const target = uploadTarget('modal', { model: 'HpSlider', key: 'image', recordId: '5', section: 'hpsliders' });

        expect(target.url).toBe('/admin/api/filePond/HpSlider/image/5?section=hpsliders');
        expect(target.fields()).toEqual({ _token: 'meta-token' });
        expect(target.serverId({ status: 'OK', data: { file_name: 'stored.png', url: '/storage/stored.png' } })).toBe('stored.png');
        expect(target.serverId({ status: 'OK', data: {} })).toBe('');
    });

    it('posts a quick modal upload of a record not saved yet to its model field', () => {
        expect(uploadTarget('modal', { model: 'HpSlider', key: 'image', section: 'hpsliders' }).url)
            .toBe('/admin/api/filePond/HpSlider/image?section=hpsliders');
    });
});
