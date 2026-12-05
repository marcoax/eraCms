import { afterEach, describe, expect, it } from 'vitest';
import { nextTick } from 'vue';
import { initMapFields } from './map-fields';
import { cleanupAdminFields } from './admin-fields';

const messages = {
    address: 'Indirizzo',
    search: 'Cerca',
    not_found: 'Posizione non trovata',
    search_failed: 'Ricerca fallita',
    unavailable: 'Mappa non disponibile',
};

let maps;
let geocodeAnswer;

/** A stand-in for the parts of the Google Maps API the field uses. */
function fakeGoogleMaps() {
    const latLng = (lat, lng) => ({ lat: () => lat, lng: () => lng });

    maps = {
        map: undefined,
        marker: undefined,
        geocodeRequests: [],
        LatLng: function (lat, lng) {
            return latLng(lat, lng);
        },
        Map: function (element, options) {
            maps.map = this;
            this.element = element;
            this.options = options;
            this.setCenter = (center) => { this.center = center; };
            this.setZoom = (zoom) => { this.zoom = zoom; };
        },
        Marker: function (options) {
            maps.marker = this;
            this.options = options;
            this.listeners = {};
            this.setMap = (map) => { this.map = map; };
            this.setPosition = (position) => { this.position = position; };
            this.getPosition = () => this.position;
            this.addListener = (event, listener) => {
                this.listeners[event] = listener;
                return { remove: () => { delete this.listeners[event]; } };
            };
        },
        Geocoder: function () {
            this.geocode = (request, callback) => {
                maps.geocodeRequests.push(request);
                geocodeAnswer(callback, latLng);
            };
        },
    };

    window.google = { maps };
}

async function render(lat = '', lng = '', config = { latField: 'lat', lngField: 'lng' }) {
    document.body.innerHTML = `<form><div data-admin-map data-lat="${lat}" data-lng="${lng}" data-config='${JSON.stringify(config)}' data-messages='${JSON.stringify(messages)}'></div></form>`;
    initMapFields();
    await nextTick();

    return document.querySelector('form');
}

function submitted(form) {
    return Array.from(new FormData(form).entries());
}

function error() {
    return document.querySelector('[aria-live="assertive"]')?.textContent.trim() ?? '';
}

async function search(address) {
    const input = document.querySelector('input[type="text"]');
    input.value = address;
    input.dispatchEvent(new Event('input'));
    document.querySelector('button').click();
    await nextTick();
}

afterEach(() => {
    cleanupAdminFields(document);
    delete window.google;
    document.body.innerHTML = '';
});

describe('admin map fields', () => {
    it('releases map listeners and ignores late geocoding after repeated fragment cleanup', async () => {
        fakeGoogleMaps();
        for (let index = 0; index < 3; index++) {
            let finishSearch;
            geocodeAnswer = callback => { finishSearch = callback; };
            await render('45.6951822', '9.6714131');
            await search('Roma');
            expect(window.gm_authFailure).toBeTypeOf('function');

            cleanupAdminFields(document);
            cleanupAdminFields(document);
            finishSearch([{ geometry: { location: new maps.LatLng(41, 12) } }], 'OK');

            expect(maps.marker.listeners).toEqual({});
            expect(maps.marker.map).toBeNull();
            expect(maps.map.center).toBeUndefined();
            expect(window.gm_authFailure).toBeUndefined();
        }
    });
    it('opens on the stored coordinates and submits them unchanged', async () => {
        fakeGoogleMaps();
        const form = await render('45.6951822', '9.6714131');

        expect(submitted(form)).toEqual([['lat', '45.6951822'], ['lng', '9.6714131']]);
        expect(maps.map.options.center.lat()).toBe(45.6951822);
        expect(maps.marker.map).toBe(maps.map);
        expect(maps.marker.position.lng()).toBe(9.6714131);
        expect(maps.marker.options.draggable).toBe(true);
        expect(document.body.textContent).toContain('45.6951822');
    });

    it('submits the coordinates under the field names of its configuration', async () => {
        fakeGoogleMaps();
        const form = await render('45.6951822', '9.6714131', { latField: 'latitude', lngField: 'longitude' });

        expect(submitted(form)).toEqual([['latitude', '45.6951822'], ['longitude', '9.6714131']]);
    });

    it('opens without a marker and submits empty coordinates when none are stored', async () => {
        fakeGoogleMaps();
        const form = await render();

        expect(submitted(form)).toEqual([['lat', ''], ['lng', '']]);
        expect(maps.map).toBeDefined();
        expect(maps.marker.map).toBeUndefined();
    });

    it('moves the marker and the coordinates to the address found', async () => {
        fakeGoogleMaps();
        geocodeAnswer = (callback, latLng) => callback([{ geometry: { location: latLng(41.9027835, 12.4963655) } }], 'OK');
        const form = await render();

        await search('Roma');

        expect(maps.geocodeRequests).toEqual([{ address: 'Roma' }]);
        expect(submitted(form)).toEqual([['lat', '41.9027835'], ['lng', '12.4963655']]);
        expect(maps.marker.map).toBe(maps.map);
        expect(maps.map.center.lat()).toBe(41.9027835);
        expect(error()).toBe('');
    });

    it('shows an error and keeps the coordinates when the address is not found', async () => {
        fakeGoogleMaps();
        geocodeAnswer = (callback) => callback(null, 'ZERO_RESULTS');
        const form = await render('45.6951822', '9.6714131');

        await search('nowhere');

        expect(error()).toBe('Posizione non trovata');
        expect(submitted(form)).toEqual([['lat', '45.6951822'], ['lng', '9.6714131']]);
    });

    it('shows an error when the search itself fails', async () => {
        fakeGoogleMaps();
        geocodeAnswer = (callback) => callback(null, 'OVER_QUERY_LIMIT');
        await render();

        await search('Roma');

        expect(error()).toBe('Ricerca fallita');
    });

    it('does not submit the form when searching with Enter', async () => {
        fakeGoogleMaps();
        geocodeAnswer = (callback, latLng) => callback([{ geometry: { location: latLng(1, 2) } }], 'OK');
        await render();
        const input = document.querySelector('input[type="text"]');
        input.value = 'Roma';
        input.dispatchEvent(new Event('input'));

        const enter = new KeyboardEvent('keydown', { key: 'Enter', cancelable: true });
        input.dispatchEvent(enter);

        expect(enter.defaultPrevented).toBe(true);
        expect(maps.geocodeRequests).toEqual([{ address: 'Roma' }]);
    });

    it('takes the coordinates of the dragged marker', async () => {
        fakeGoogleMaps();
        const form = await render('45.6951822', '9.6714131');

        maps.marker.position = { lat: () => 45.12345678901, lng: () => 9.98765432101 };
        maps.marker.listeners.dragend();
        await nextTick();

        expect(submitted(form)).toEqual([['lat', '45.1234568'], ['lng', '9.9876543']]);
    });

    it('clears a search error once the marker is dragged', async () => {
        fakeGoogleMaps();
        geocodeAnswer = (callback) => callback(null, 'ZERO_RESULTS');
        await render('45.6951822', '9.6714131');
        await search('nowhere');

        maps.marker.position = { lat: () => 45, lng: () => 9 };
        maps.marker.listeners.dragend();
        await nextTick();

        expect(error()).toBe('');
    });

    it('shows an error and still submits the stored coordinates when the API is unavailable', async () => {
        const form = await render('45.6951822', '9.6714131');

        expect(error()).toBe('Mappa non disponibile');
        expect(document.querySelector('[style*="height: 300px"]').style.display).toBe('none');
        expect(submitted(form)).toEqual([['lat', '45.6951822'], ['lng', '9.6714131']]);
    });

    it('shows an error when Google rejects the key', async () => {
        fakeGoogleMaps();
        await render();

        window.gm_authFailure();
        await nextTick();

        expect(error()).toBe('Mappa non disponibile');
    });
});
