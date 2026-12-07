import { importLibrary, setOptions } from '@googlemaps/js-api-loader';

const apiKey: string = import.meta.env.VITE_GOOGLE_API_KEY ?? '';

export const googleMapId: string = import.meta.env.VITE_GOOGLE_MAP_ID || 'DEMO_MAP_ID';

/**
 * The map search is offered only when VITE_GOOGLE_API_KEY is set.
 */
export const googleMapsEnabled: boolean = apiKey !== '';

let loading: Promise<typeof google> | null = null;

/**
 * Load the Maps JavaScript API once with the libraries the address search uses.
 * @googlemaps/js-api-loader 2.x: setOptions() + importLibrary(); the Loader class is deprecated.
 */
export function loadGoogleMaps(): Promise<typeof google> {
    if (loading) return loading;

    setOptions({ key: apiKey, v: 'weekly' });

    loading = Promise.all([
        importLibrary('maps'),
        importLibrary('marker'),
        importLibrary('places'),
        importLibrary('geocoding'),
    ]).then(() => window.google);

    return loading;
}

export async function geocode(request: google.maps.GeocoderRequest): Promise<google.maps.GeocoderResult[]> {
    const g = await loadGoogleMaps();
    const { results } = await new g.maps.Geocoder().geocode(request);

    return results;
}

export async function fetchPlace(id: string): Promise<google.maps.places.Place> {
    const g = await loadGoogleMaps();
    const { place } = await new g.maps.places.Place({ id }).fetchFields({
        fields: ['addressComponents', 'displayName', 'formattedAddress', 'location'],
    });

    return place;
}

export function placeMarker(
    position: google.maps.LatLng | google.maps.LatLngLiteral,
    map: google.maps.Map,
): google.maps.marker.AdvancedMarkerElement {
    return new google.maps.marker.AdvancedMarkerElement({ position, map });
}
