import { importLibrary, setOptions } from '@googlemaps/js-api-loader';
import type { App, InjectionKey } from 'vue';
import { inject } from 'vue';

const PRELOAD_LIBRARIES = ['core', 'maps', 'places'] as const;


type MapsLibraryMap = {
    core: google.maps.CoreLibrary;
    drawing: google.maps.DrawingLibrary;
    elevation: google.maps.ElevationLibrary;
    geocoding: google.maps.GeocodingLibrary;
    geometry: google.maps.GeometryLibrary;
    journeySharing: google.maps.JourneySharingLibrary;
    maps: google.maps.MapsLibrary;
    maps3d: google.maps.Maps3DLibrary;
    marker: google.maps.MarkerLibrary;
    places: google.maps.PlacesLibrary;
    routes: google.maps.RoutesLibrary;
    streetView: google.maps.StreetViewLibrary;
    visualization: google.maps.VisualizationLibrary;
};
type MapsLibraryName = keyof MapsLibraryMap;
type PickLibraries<K extends readonly MapsLibraryName[]> = {
    [P in K[number]]: MapsLibraryMap[P];
};
const libraryCache = new Map<MapsLibraryName, Promise<MapsLibraryMap[MapsLibraryName]>>();

let isConfigured = false;
let mapsInstance: typeof google.maps | null = null;
let mapsPromise: Promise<typeof google.maps> | null = null;

const ensureConfigured = () => {
    if (isConfigured) {
        return;
    }

    const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY;

    if (!apiKey) {
        throw new Error(
            'Missing Google Maps API key. Set VITE_GOOGLE_MAPS_API_KEY in your environment.',
        );
    }

    setOptions({
        key: apiKey,
        v: 'weekly',
    });

    isConfigured = true;
};

const getLibraryPromise = <TName extends MapsLibraryName>(
    library: TName,
): Promise<MapsLibraryMap[TName]> => {
    ensureConfigured();

    if (!libraryCache.has(library)) {
        libraryCache.set(
            library,
            importLibrary(library) as Promise<MapsLibraryMap[MapsLibraryName]>,
        );
    }

    return libraryCache.get(library)! as Promise<MapsLibraryMap[TName]>;
};

function loadLibrary<const TNames extends readonly MapsLibraryName[]>(
    ...libraries: TNames
): Promise<PickLibraries<TNames>> {
    return Promise.all(libraries.map(getLibraryPromise)).then((loaded) => {
        const entries = libraries.map((lib, i) => [lib, loaded[i]] as const);
        return Object.fromEntries(entries) as PickLibraries<TNames>;
    });
}

const requireMaps = (): typeof google.maps => {
    if (!mapsInstance) {
        throw new Error(
            'Google Maps JS API not loaded yet. Await $mapsReady() before accessing $maps.',
        );
    }

    return mapsInstance;
};

const mapsProxy = new Proxy({} as typeof google.maps, {
    get(_target, property) {
        const maps = requireMaps();
        const value = (maps as Record<PropertyKey, unknown>)[property as PropertyKey];
        return typeof value === 'function' ? value.bind(maps) : value;
    },
}) as typeof google.maps;

type importLibrary = typeof loadLibrary;

type MapsContext = {
    maps: typeof google.maps;
    ready: () => Promise<typeof google.maps>;
    importLibrary: importLibrary;
};

const mapsSymbol: InjectionKey<MapsContext> = Symbol('google-maps');

export const loadGoogleMaps = (): Promise<typeof google.maps> => {
    if (mapsInstance) {
        return Promise.resolve(mapsInstance);
    }

    mapsPromise ??= loadLibrary(...PRELOAD_LIBRARIES).then(() => {
        mapsInstance = google.maps;
        return mapsInstance;
    });

    return mapsPromise;
};

export const googleMapsPlugin = {
    install(app: App) {
        const ready = () => loadGoogleMaps();

        Object.defineProperty(app.config.globalProperties, '$maps', {
            configurable: true,
            get: requireMaps,
        });

        app.config.globalProperties.$mapsReady = ready;
        app.config.globalProperties.$mapsImportLibrary = loadLibrary;

        app.provide(mapsSymbol, {
            maps: mapsProxy,
            ready,
            importLibrary: loadLibrary
        });

        void ready().catch((error) => {
            console.error('[google-maps]', error);
        });
    },
};

export const useMaps = (): MapsContext => {
    const context = inject(mapsSymbol, null);

    if (!context) {
        throw new Error('useMaps() called without installing googleMapsPlugin.');
    }

    return context;
};

export type {
    importLibrary,
    MapsContext,
    MapsLibraryMap,
    MapsLibraryName,
};
