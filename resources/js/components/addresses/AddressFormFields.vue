<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Address } from '@/types';
import InputField from "@/components/InputField.vue"
import { useGMapsApiKey } from '@/composables/useGMapsApiKey';
import { GoogleMap } from 'vue3-google-map'
import { useGeolocation } from '@vueuse/core'
import { MapPin, ExternalLink } from 'lucide-vue-next'
import { ref, computed, watch, onMounted, } from 'vue';
import GMapAutoComplete from '@/components/GMapAutoComplete.vue';
import { parseGoogleAddressFromPlace } from '@/lib/gmap';
import { useAddress } from '@/composables/useAddress';
import { usePage } from '@inertiajs/vue3';
type CustomerOption = {
    id: number;
    name: string;
};

type FormErrors = Record<string, string | string[] | undefined>;

const props = defineProps<{
    customers: CustomerOption[];
    errors: FormErrors;
    address?: Partial<Address>;
}>();

const page = usePage();
const settings = computed(() => page.props.settings);
const erpNextBaseUrl = computed(() => settings.value.erpnext.base_url);

const erpNextDocumentUrl = computed(() => {
    if (!props.address?.erpnext_docname || !erpNextBaseUrl.value) {
        return null;
    }
    return `${erpNextBaseUrl.value}/app/address/${props.address.erpnext_docname}`;
});

const resolveError = (key: string): string | undefined => {
    const value = props.errors[key];

    if (Array.isArray(value)) {
        return value[0];
    }

    return value ?? undefined;
};



const { addressModel, formatAddress, pinndedAddresIsValid } = useAddress()
const gMapApiKey = useGMapsApiKey()

const mapRef = ref<InstanceType<typeof GoogleMap> | null>(null)
const mapReady = computed<Boolean>(() => mapRef.value?.ready === true)
const mapApi = computed<typeof google.maps | undefined>(() => mapRef.value?.api)
const mapDragEnd = function () {
    const center = mapRef.value?.map?.getCenter()
    if (!center) return
    addressModel.value.latitude = center.lat()
    addressModel.value.longitude = center.lng()
    console.log(addressModel.value)
}
const placeChanged = (place: google.maps.places.PlaceResult) => {
    const result = parseGoogleAddressFromPlace(place)
    addressModel.value = {
        province: result.province as string,
        city: result.city as string,
        district: result.district as string,
        postal_code: result.postalCode as string,
        latitude: result.lat as number,
        longitude: result.lng as number,
        detail: result.detail as string
    }

    mapRef.value?.map?.setCenter({ lat: result.lat as number, lng: result.lng as number })
}


const setMapCenter = () => {
    let center: google.maps.LatLngLiteral = { lat: -6.3045256, lng: 106.9897175 }
    const { latitude, longitude } = addressModel.value
    const savedCenter = { lat: latitude, lng: longitude }
    if (pinndedAddresIsValid().value) {
        center = savedCenter as typeof center
    }else{
        addressModel.value.latitude = center.lat
        addressModel.value.longitude = center.lng
    }
    if (mapReady.value) {
        mapRef.value?.map?.setCenter(center)
    }
}
watch([
    () => mapReady.value,
], (a) => {
    setMapCenter()
})

onMounted(() => {
    addressModel.value = props.address || {} as Address
})

</script>

<template>
    <div class="grid gap-8 lg:grid-cols-2">
        <div class="space-y-4">
            <div class="grid gap-2">
                <Label for="customer_id">Customer</Label>
                <select id="customer_id" name="customer_id" :value="props.address?.customer_id" required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm">
                    <option value="" disabled>Select customer...</option>
                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                        {{ customer.name }}
                    </option>
                </select>
                <InputError :message="resolveError('customer_id')" />
            </div>

            <div class="grid gap-2">
                <Label for="erpnext_docname">ERPNext Document Name</Label>
                <div class="flex gap-2">
                    <input
                        id="erpnext_docname"
                        name="erpnext_docname"
                        type="text"
                        :value="address?.erpnext_docname ?? ''"
                        placeholder="Enter ERPNext document name"
                        class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground flex-1 min-w-0 rounded-md border bg-transparent px-3 py-2 text-base font-mono shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm"
                    />
                    <a
                        v-if="erpNextDocumentUrl"
                        :href="erpNextDocumentUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-3 py-2 text-sm font-medium ring-offset-background transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        title="Open in ERPNext"
                    >
                        <ExternalLink class="h-4 w-4" />
                    </a>
                </div>
                <p class="text-xs text-muted-foreground">
                    Enter the ERPNext document name to link this address.
                </p>
                <InputError :message="resolveError('erpnext_docname')" />
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <InputField name="title" label="Title" required :default-value="address?.title ?? ''"
                    placeholder="Head office, Warehouse A, etc." autocomplete="off"
                    :error-message="resolveError('title')" />

                <InputField name="type" label="Type" required :default-value="address?.type ?? ''"
                    placeholder="Billing, Shipping, Pickup..." autocomplete="off"
                    :error-message="resolveError('type')" />
            </div>
            <div class="flex items-start gap-3">
                <Checkbox id="is_primary" name="is_primary" value="1" :default-value="address?.is_primary ?? false" />
                <div class="space-y-1">
                    <Label for="is_primary">Primary address</Label>
                    <p class="text-sm text-muted-foreground">
                        Mark as the main address for this customer.
                    </p>
                    <InputError :message="resolveError('is_primary')" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="notes">Notes</Label>
                <textarea id="notes" name="notes" required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground min-h-[8rem] w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm"
                    placeholder="Nama jalan, nomor rumah, patokan (diisi otomatis dari pinpoint, silakan sesuaikan)">{{ props.address?.notes }}</textarea>
                <InputError :message="resolveError('notes')" />
            </div>

        </div>

        <div class="space-y-4">
            <div class="grid gap-6 md:grid-cols-2">
                <InputField name="contact_name" label="Contact name" required
                    :default-value="address?.contact_name ?? ''" placeholder="Contact person" autocomplete="off"
                    :error-message="resolveError('contact_name')" />

                <InputField name="contact_phone" label="Contact phone" required
                    :default-value="address?.contact_phone ?? ''" placeholder="Contact phone number" autocomplete="tel"
                    :error-message="resolveError('contact_phone')" />
            </div>
            <div class="grid gap-2" v-show="mapReady">
                <Label>Pinpoint</Label>
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <GoogleMap ref="mapRef" :api-key="gMapApiKey"
                        style="width: 100%; height: 300px; position: relative;" :zoom="18" :max-zoom="19" :min-zoom="15"
                        @dragend="mapDragEnd" :map-type-control="false" :libraries="['places']">
                        <div
                            class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 transform-[translate(0,-47%)]">
                            <div style="height: 60px; width: 60px; color: rgb(0, 170, 91);">
                                <svg width="100%" height="100%" viewBox="0 0 24 24" fill="currentColor"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M12 2.24A7.67 7.67 0 0 0 4.25 10c0 7.36 7.08 11.48 7.38 11.66a.81.81 0 0 0 .74 0c.3-.18 7.38-4.3 7.38-11.66A7.669 7.669 0 0 0 12 2.24ZM12 13a3 3 0 1 1 0-6.001A3 3 0 0 1 12 13Z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                        <div class="absolute top-0 mt-4 ml-4 w-3/4">
                            <GMapAutoComplete v-if="mapApi" :api="mapApi" @place_changed="placeChanged" />
                        </div>
                    </GoogleMap>
                    <div class="flex flex-row px-4 py-4 items-center justify-between">
                        <div class="flex flex-row items-center">
                            <MapPin class="pr-4 w-10 h-10" />
                            <span class="text-slate-900">
                                <span class="font-medium">{{ formatAddress() }}</span>
                                <p class="text-sm" v-if="!pinndedAddresIsValid().value">Belum ada pinpoint</p>
                            </span>
                        </div>
                        <span class="text-[0.6rem] justify-self-end">
                            <p>{{ addressModel.latitude }}</p>
                            <p>{{ addressModel.longitude }}</p>
                        </span>
                    </div>
                </div>

            </div>
            <div class="grid gap-6 md:grid-cols-3" v-show="!mapReady">
                <InputField name="district" label="District" class="bg-muted/40"
                    :error-message="resolveError('district')" v-model="addressModel.district" />

                <InputField name="city" label="City / Regency" class="bg-muted/40" :error-message="resolveError('city')"
                    v-model="addressModel.city" />

                <InputField name="province" label="Province" class="bg-muted/40"
                    :error-message="resolveError('province')" v-model="addressModel.province" />
            </div>
            <div class="grid gap-6 md:grid-cols-2" v-show="!mapReady">
                <InputField label="Latitude" class="bg-mute/40" name="coordinates[lat]"
                    :error-message="resolveError('coordinates[lat]')" v-model="addressModel.latitude" />
                <InputField label="Latitude" class="bg-mute/40" name="coordinates[lng]"
                    :error-message="resolveError('coordinates[lng]')" v-model="addressModel.longitude" />
            </div>
            <div class="grid gap-2">
                <Label for="detail">Detail</Label>
                <textarea id="detail" name="detail" required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground min-h-[8rem] w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm"
                    placeholder="Nama jalan, nomor rumah, patokan (diisi otomatis dari pinpoint, silakan sesuaikan)"
                    v-model="addressModel.detail"></textarea>
                <InputError :message="resolveError('detail')" />
            </div>

        </div>
    </div>
</template>
