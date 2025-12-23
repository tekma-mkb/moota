<script setup lang="ts">
import AddressController from '@/actions/App/Http/Controllers/AddressController';
import DataTable from '@/components/DataTable.vue';
import FlashAlert from '@/components/FlashAlert.vue';
import ErpNextDocname from '@/components/ErpNextDocname.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createAddress, edit as editAddress, index as indexAddresses, pull as pullAddresses } from '@/routes/addresses';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem, DataTableResponse } from '@/types';

const page = usePage<AppPageProps<{
    datatable: DataTableResponse
}>>();

const datatable = computed(() => page.props.datatable);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Addresses',
        href: indexAddresses().url,
    },
];

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this address? This action cannot be undone.')) {
        event.preventDefault();
    }
};

const formatCoordinates = (coordinates: any) => {
    if (!coordinates) return '—';

    const lat = Number(coordinates.lat);
    const lng = Number(coordinates.lng);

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
                    description="Search, edit, or remove address records"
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

            <FlashAlert />

            <DataTable :table="datatable">
                <template #cell-erpnext_docname="{ row, value }">
                    <ErpNextDocname :docname="value" doctype="address" />
                </template>

                <template #cell-title="{ row, value }">
                    <div class="flex flex-col gap-1">
                        <span class="font-medium text-foreground">{{ value }}</span>
                        <span class="text-xs uppercase tracking-wide text-muted-foreground">{{ row.type }}</span>
                    </div>
                </template>

                <template #cell-customer_name="{ row, value }">
                    {{ value || '—' }}
                </template>

                <template #cell-contact_name="{ row, value }">
                    <div class="flex flex-col gap-1" v-if="row.contact_name || row.contact_phone">
                        <span v-if="value" class="font-medium text-foreground">{{ value }}</span>
                        <span v-if="row.contact_phone" class="text-xs text-muted-foreground">{{ row.contact_phone }}</span>
                    </div>
                    <span v-else>—</span>
                </template>

                <template #cell-district="{ row, value }">
                    <div class="flex flex-col gap-1">
                        <span class="font-medium text-foreground">{{ value }}, {{ row.city }}</span>
                        <span class="text-xs text-muted-foreground">{{ row.province }}</span>
                    </div>
                </template>

                <template #cell-is_primary="{ row, value }">
                    <span
                        class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium uppercase tracking-wide"
                        :class="value
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200 border border-emerald-200/70 dark:border-emerald-800/70'
                            : 'bg-slate-100 text-slate-700 dark:bg-slate-900/30 dark:text-slate-200 border border-slate-200/70 dark:border-slate-800/70'"
                        >
                        {{ value ? 'Primary' : 'Secondary' }}
                    </span>
                </template>

                <template #cell-coordinates="{ row, value }">
                    {{ formatCoordinates(value) }}
                </template>

                <template #cell-notes="{ row, value }">
                    <span class="max-w-xs block truncate">{{ value || '—' }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="editAddress({ address: row.id }).url">
                                Edit
                            </Link>
                        </Button>

                        <Form
                            v-bind="AddressController.destroy.form({
                                address: row.id,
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
                </template>

                <template #empty>
                    <div class="flex flex-col items-center justify-center gap-2 py-14 text-center text-sm text-muted-foreground">
                        <p>No addresses found for the current filters.</p>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="createAddress().url">Add your first address</Link>
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>