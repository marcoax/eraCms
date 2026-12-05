<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import UniqueID from '../../features/UniqueID.js';
import BaseErrorMessage from '../BaseComponent/BaseErrorMessage.vue';

type LatLng = { lat(): number; lng(): number };
type GoogleMap = { setCenter(center: LatLng): void; setZoom(zoom: number): void };
type GoogleMarker = {
    setMap(map: GoogleMap | null): void;
    setPosition(position: LatLng): void;
    getPosition(): LatLng | null | undefined;
    addListener(event: string, listener: () => void): { remove(): void };
};
type GeocoderResult = { geometry: { location: LatLng } };
type GoogleMaps = {
    LatLng: new (lat: number, lng: number) => LatLng;
    Map: new (element: HTMLElement, options: { center: LatLng; zoom: number }) => GoogleMap;
    Marker: new (options: { draggable: boolean }) => GoogleMarker;
    Geocoder: new () => {
        geocode(request: { address: string }, callback: (results: GeocoderResult[] | null, status: string) => void): void;
    };
};

declare global {
    interface Window {
        google?: { maps?: GoogleMaps };
        gm_authFailure?: () => void;
    }
}

type MapMessages = { address: string; search: string; not_found: string; search_failed: string; unavailable: string };

const props = defineProps<{
    lat: string;
    lng: string;
    /** The names the coordinates are submitted under, declared by `GeoMap`. */
    latField: string;
    lngField: string;
    messages: MapMessages;
}>();

/** Where the map opens when the record has no position yet. */
const DEFAULT_CENTER = { lat: 45.6951822, lng: 9.6714131, zoom: 8 };
const POSITION_ZOOM = 14;

const uuid = `map-${UniqueID().getID()}`;
const lat = ref(props.lat);
const lng = ref(props.lng);
const address = ref('');
const error = ref('');
const canvas = ref<HTMLElement | null>(null);
const isUnavailable = ref(false);
const hasPosition = computed(() => lat.value !== '' && lng.value !== '');

let map: GoogleMap | undefined;
let marker: GoogleMarker | undefined;
let dragListener: { remove(): void } | undefined;
let disposed = false;
const authFailure = (): void => { error.value = props.messages.unavailable; };

/** Seven decimals match the `decimal(10, 7)` columns, about a centimetre. */
function place(position: LatLng): void {
    lat.value = position.lat().toFixed(7);
    lng.value = position.lng().toFixed(7);
}

function search(): void {
    const maps = window.google?.maps;
    const currentMap = map;
    const currentMarker = marker;
    if (!maps || !currentMap || !currentMarker || address.value.trim() === '') {
        return;
    }

    new maps.Geocoder().geocode({ address: address.value.trim() }, (results, status) => {
        if (disposed) {
            return;
        }
        if (status !== 'OK' || !results?.length) {
            error.value = status === 'ZERO_RESULTS' ? props.messages.not_found : props.messages.search_failed;
            return;
        }

        const location = results[0].geometry.location;
        error.value = '';
        currentMap.setCenter(location);
        currentMap.setZoom(POSITION_ZOOM);
        currentMarker.setPosition(location);
        currentMarker.setMap(currentMap);
        place(location);
    });
}

onMounted(() => {
    const maps = window.google?.maps;
    if (!maps || !canvas.value) {
        isUnavailable.value = true;
        error.value = props.messages.unavailable;
        return;
    }

    // Google calls this global when it rejects the API key, after the map has been drawn.
    window.gm_authFailure = authFailure;

    const center = hasPosition.value
        ? new maps.LatLng(Number(lat.value), Number(lng.value))
        : new maps.LatLng(DEFAULT_CENTER.lat, DEFAULT_CENTER.lng);

    map = new maps.Map(canvas.value, { center, zoom: hasPosition.value ? POSITION_ZOOM : DEFAULT_CENTER.zoom });
    marker = new maps.Marker({ draggable: true });
    dragListener = marker.addListener('dragend', () => {
        const position = marker!.getPosition();
        if (position) {
            error.value = '';
            place(position);
        }
    });

    if (hasPosition.value) {
        marker.setPosition(center);
        marker.setMap(map);
    }
});

onBeforeUnmount(() => {
    disposed = true;
    dragListener?.remove();
    marker?.setMap(null);
    if (window.gm_authFailure === authFailure) {
        delete window.gm_authFailure;
    }
});
</script>

<template>
  <div class="@container flex min-w-0 flex-col gap-3">
    <input
      :name="latField"
      type="hidden"
      :value="lat"
    >
    <input
      :name="lngField"
      type="hidden"
      :value="lng"
    >
    <div class="flex min-w-0 flex-col gap-2 @sm:flex-row @sm:items-end">
      <div class="flex min-w-0 flex-1 flex-col gap-2">
        <label
          :for="uuid"
          class="form-label mb-0"
        >
          {{ messages.address }}
        </label>
        <input
          :id="uuid"
          v-model="address"
          class="form-control h-[44px]"
          type="text"
          :aria-label="messages.address"
          :placeholder="messages.address"
          @keydown.enter.prevent="search"
        >
      </div>
      <button
        class="btn btn-outline h-[44px] w-full @sm:w-auto"
        type="button"
        @click="search"
      >
        <i
          class="fa fa-search"
          aria-hidden="true"
        /> {{ messages.search }}
      </button>
    </div>
    <BaseErrorMessage
      v-if="error"
      :id="`${uuid}-error`"
    >
      {{ error }}
    </BaseErrorMessage>
    <div
      v-show="!isUnavailable"
      ref="canvas"
      class="w-full min-w-0 overflow-hidden rounded-lg border border-input bg-muted"
      style="height: 300px"
    />
    <small
      v-if="hasPosition"
      class="break-all font-mono text-[12px] leading-relaxed text-muted-foreground"
    >
      {{ lat }}, {{ lng }}
    </small>
  </div>
</template>
