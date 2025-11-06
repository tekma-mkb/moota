import { AppPageProps } from '@/types/index';
import type {
    ImportLibrariesFn,
    ImportLibraryFn,
    MapsLibraryMap,
    MapsLibraryName,
} from '@/plugins/googleMaps';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        readonly VITE_GOOGLE_MAPS_API_KEY?: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    interface PageProps extends InertiaPageProps, AppPageProps {}
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
        $maps: typeof google.maps;
        $mapsReady: () => Promise<typeof google.maps>;
        $mapsImportLibrary: ImportLibraryFn;
        $mapsImportLibraries: ImportLibrariesFn;
    }
}
