<script setup lang="ts">
import AddressController from '@/actions/App/Http/Controllers/AddressController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import Pagination from '@/components/Pagination.vue';
import SearchForm from '@/components/SearchForm.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createAddress, edit as editAddress, index as indexAddresses, pull as pullAddresses } from '@/routes/addresses';
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ExternalLink } from 'lucide-vue-next';

import type { Address, AppPageProps, BreadcrumbItem, Paginated } from '@/types';

const page = usePage<AppPageProps<{ addresses: Paginated<Address>; filters: { search?: string | null } }>>();

const addresses = computed(() => page.props.addresses);
const filters = computed(() => page.props.filters ?? {});
const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url);

const getErpNextDocumentUrl = (docname: string) => {
    console.log(erpNextBaseUrl.value)
    if (!erpNextBaseUrl.value || !docname) {
        return undefined;
    }
    return `${erpNextBaseUrl.value}/app/address/${docname}`;
};
const search = ref(filters.value.search ?? '');
const activeSearch = computed(() => filters.value.search ?? '');
const flash = computed(() => page.props.flash);

const resolveFlashClasses = (type: string | null | undefined): string => {
    switch (type) {
        case 'success':
            return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-900/20 dark:text-emerald-200';
        case 'warning':
            return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-900/20 dark:text-amber-200';
        case 'error':
            return 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200';
        default:
            return 'border-primary/30 bg-primary/10 text-primary-700 dark:border-primary/40 dark:bg-primary/10 dark:text-primary-200';
    }
};

const flashAlert = computed(() => {
    const message = flash.value?.message;

    if (!message) {
        return null;
    }

    return {
        message,
        classes: resolveFlashClasses(flash.value?.type),
    };
});

watch(
    () => filters.value.search,
    (value) => {
        search.value = value ?? '';
    },
    { immediate: true },
);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Addresses',
        href: indexAddresses().url,
    },
];

const resultsSummary = computed(() => {
    if (!addresses.value) {
        return '';
    }

    if (addresses.value.data.length === 0) {
        return activeSearch.value
            ? 'No addresses match your filters yet.'
            : 'No addresses yet.';
    }

    const from = addresses.value.from ?? 0;
    const to = addresses.value.to ?? addresses.value.data.length;
    return `Showing ${from}–${to} of ${addresses.value.total} addresses`;
});

const submitSearch = () => {
    router.get(
        indexAddresses().url,
        { search: search.value || null },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const resetSearch = () => {
    search.value = '';
    submitSearch();
};

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this address?')) {
        event.preventDefault();
    }
};

const formatCoordinates = (coordinates: Address['coordinates']) => {
    if (!coordinates) {
        return '—';
    }

    const lat = Number((coordinates as Record<string, unknown>).lat);
    const lng = Number((coordinates as Record<string, unknown>).lng);

    if (Number.isFinite(lat) && Number.isFinite(lng)) {
        return `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
    }

    return '—';
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Addresses" />

        <div class="space-y-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <HeadingSmall
                    title="Addresses"
                    description="Search, edit, or remove customer addresses"
                />

                <div class="flex items-center gap-2">
                    <Form
                        v-bind="pullAddresses.form()"
                        :options="{ preserveScroll: true }"
                        class="flex items-center gap-2"
                        v-slot="{ processing, recentlySuccessful }"
                    >
                        <Button
                            type="submit"
                            variant="outline"
                            size="sm"
                            :disabled="processing"
                        >
                            <span v-if="processing">Pulling...</span>
                            <span v-else>Pull from ERPNext</span>
                        </Button>

                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0 translate-y-1"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0 -translate-y-1"
                        >
                            <span
                                v-show="recentlySuccessful"
                                class="text-xs text-muted-foreground"
                            >
                                Sync requested.
                            </span>
                        </Transition>
                    </Form>

                    <Button as-child>
                        <Link :href="createAddress().url">New address</Link>
                    </Button>
                </div>
            </div>

            <Transition
                enter-active-class="transition ease-in-out"
                enter-from-class="opacity-0 -translate-y-1"
                leave-active-class="transition ease-in-out"
                leave-to-class="opacity-0 -translate-y-1"
            >
                <div
                    v-if="flashAlert"
                    class="rounded-md border px-4 py-3 text-sm shadow-sm"
                    :class="flashAlert.classes"
                >
                    {{ flashAlert.message }}
                </div>
            </Transition>

            <SearchForm
                v-model="search"
                label="Search addresses"
                placeholder="Search by title, type, contact, or location"
                @search="submitSearch"
                @reset="resetSearch"
            />

            <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground">
                <p>{{ resultsSummary }}</p>
                <p v-if="activeSearch" class="rounded-full border border-border px-3 py-1 text-xs uppercase tracking-wide">
                    Filter: “{{ activeSearch }}”
                </p>
            </div>

            <div class="space-y-4">
                <div
                    v-if="addresses.data.length === 0"
                    class="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border/70 bg-muted/30 py-14 text-center text-sm text-muted-foreground"
                >
                    <p>No addresses found for the current filters.</p>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="createAddress().url">Add your first address</Link>
                    </Button>
                </div>

                <div v-else class="overflow-hidden rounded-xl border border-border/60 bg-card shadow-sm">
                    <table class="min-w-full divide-y divide-border/70">
                        <thead class="bg-muted/60">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Address
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    ERPNext Doc
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Customer
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Contact
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Location
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Primary
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Coordinates
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Notes
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60 bg-background">
                            <tr
                                v-for="address in addresses.data"
                                :key="address.id"
                                class="transition hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-1">
                                        <span class="text-sm font-medium text-foreground">{{ address.title }}</span>
                                        <span class="text-xs uppercase tracking-wide text-muted-foreground">{{ address.type }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    <div v-if="address.erpnext_docname" class="flex items-center gap-2">
                                        <span class="font-mono text-xs bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200 px-2 py-1 rounded">
                                            {{ address.erpnext_docname }}
                                        </span>
                                        <a
                                            v-if="getErpNextDocumentUrl(address.erpnext_docname)"
                                            :href="getErpNextDocumentUrl(address.erpnext_docname)"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center justify-center rounded-md border border-input bg-background p-1 text-xs font-medium ring-offset-background transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                            title="Open in ERPNext"
                                        >
                                            <ExternalLink class="h-3 w-3" />
                                        </a>
                                    </div>
                                    <span v-else>—</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    {{ address.customer?.name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    <div class="flex flex-col gap-1" v-if="address.contact_name || address.contact_phone">
                                        <span v-if="address.contact_name" class="font-medium text-foreground">{{ address.contact_name }}</span>
                                        <span v-if="address.contact_phone" class="text-xs text-muted-foreground">{{ address.contact_phone }}</span>
                                    </div>
                                    <span v-else>—</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    <div class="flex flex-col gap-1">
                                        <span class="font-medium text-foreground">{{ address.district }}, {{ address.city }}</span>
                                        <span class="text-xs text-muted-foreground">{{ address.province }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span
                                        class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium uppercase tracking-wide"
                                        :class="address.is_primary
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200 border border-emerald-200/70 dark:border-emerald-800/70'
                                            : 'bg-slate-100 text-slate-700 dark:bg-slate-900/30 dark:text-slate-200 border border-slate-200/70 dark:border-slate-800/70'"
                                    >
                                        {{ address.is_primary ? 'Primary' : 'Secondary' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    {{ formatCoordinates(address.coordinates) }}
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground max-w-[12rem]">
                                    <span class="line-clamp-3">{{ address.notes }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <Button as-child variant="ghost" size="sm">
                                            <Link :href="editAddress({ address: address.id }).url">
                                                Edit
                                            </Link>
                                        </Button>

                                        <Form
                                            v-bind="AddressController.destroy.form({
                                                address: address.id,
                                            })"
                                            @submit="confirmDelete"
                                            v-slot="{ processing }"
                                        >
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                size="sm"
                                                :disabled="processing"
                                            >
                                                Delete
                                            </Button>
                                        </Form>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <Pagination :links="addresses.links" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
