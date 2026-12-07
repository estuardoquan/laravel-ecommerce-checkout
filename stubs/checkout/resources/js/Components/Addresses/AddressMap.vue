<script setup lang="ts">
import { computed, onBeforeUnmount, ref, shallowRef, useTemplateRef, watch } from 'vue';
import { GoogleMap } from 'vue3-google-map';
import { Button } from '@/Components/ui/button';
import AddressSearch from '@/Components/Addresses/AddressSearch.vue';
import AddressSearchList from '@/Components/Addresses/AddressSearchList.vue';
import { fetchPlace, geocode, googleMapId, loadGoogleMaps, placeMarker } from '@/composables/useGoogleMaps';
import type { AddressDraft } from '@/types/checkout';

const emit = defineEmits<{
    verify: [draft: AddressDraft];
    manual: [];
}>();

const center: google.maps.LatLngLiteral = { lat: 14.6349, lng: -90.5069 };

const map = useTemplateRef<InstanceType<typeof GoogleMap>>('map');
const marker = shallowRef<google.maps.marker.AdvancedMarkerElement | null>(null);

const results = shallowRef<google.maps.places.Place[]>([]);
const selected = shallowRef<google.maps.places.Place | null>(null);
const searching = ref(false);
const error = ref('');

const ready = computed(() => map.value?.ready ?? false);

async function search(request: google.maps.GeocoderRequest): Promise<void> {
    results.value = [];
    selected.value = null;
    error.value = '';
    searching.value = true;

    try {
        const found = await geocode(request);
        const places = await Promise.all(found.map(({ place_id }) => fetchPlace(place_id)));

        results.value = places;
        selected.value = places[0] ?? null;

        if (!places.length) error.value = 'No results.';
    } catch {
        error.value = 'The address search failed.';
    } finally {
        searching.value = false;
    }
}

function searchText(value: string): void {
    if (value) search({ address: value });
}

function searchClick(event: google.maps.MapMouseEvent): void {
    if (event.latLng) search({ location: event.latLng });
}

function moveMarker(position: google.maps.LatLng | google.maps.LatLngLiteral): void {
    const instance = map.value?.map;

    if (!instance) return;

    if (marker.value) marker.value.map = null;

    marker.value = placeMarker(position, instance);
    instance.panTo(position);
}

/**
 * Address fields from a Places API (New) place.
 */
function toDraft(place: google.maps.places.Place): AddressDraft {
    const component = (type: string, short = false): string => {
        const found = place.addressComponents?.find((c) => c.types.includes(type));

        return (short ? found?.shortText : found?.longText) ?? '';
    };

    const postalCode = [component('postal_code'), component('postal_code_suffix')].filter(Boolean).join('-');

    return {
        line_1: [component('premise'), component('route', true), component('street_number', true), component('sublocality_level_1')]
            .filter(Boolean)
            .join(' '),
        line_2: '',
        city: component('locality') || component('administrative_area_level_2'),
        state: component('administrative_area_level_1'),
        country: component('country'),
        zip_code: postalCode,
    };
}

watch(ready, (isReady) => {
    if (isReady) moveMarker(selected.value?.location ?? center);
});

watch(selected, (place) => {
    if (place?.location) moveMarker(place.location);
});

onBeforeUnmount(() => {
    if (marker.value) marker.value.map = null;
});
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-6 xl:flex xl:flex-row-reverse xl:justify-end xl:gap-3 xl:space-y-0">
            <div class="h-80 overflow-clip rounded-md xl:h-150 xl:w-2/3">
                <GoogleMap
                    ref="map"
                    :api-promise="loadGoogleMaps()"
                    :map-id="googleMapId"
                    :center="center"
                    :zoom="12"
                    color-scheme="FOLLOW_SYSTEM"
                    :street-view-control="false"
                    :map-type-control="false"
                    :clickable-icons="false"
                    style="width: 100%; height: 100%"
                    @click="searchClick"
                />
            </div>

            <div class="space-y-3 xl:w-1/3">
                <AddressSearch :searching="searching" @search="searchText" />
                <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
                <div class="no-scrollbar overflow-y-auto xl:max-h-141">
                    <AddressSearchList
                        :results="results"
                        :selected="selected"
                        :searching="searching"
                        @select="(place) => (selected = place)"
                    />
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <Button type="button" :disabled="!selected" @click="selected && emit('verify', toDraft(selected))">
                Use this address
            </Button>
            <Button type="button" variant="outline" @click="emit('manual')">Enter it manually</Button>
        </div>
    </div>
</template>

<style scoped>
.no-scrollbar {
    scrollbar-width: none;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}
</style>
