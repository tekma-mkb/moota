<script setup lang="ts">
import DataTable from '@/components/DataTable.vue';
import FlashAlert from '@/components/FlashAlert.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem, DataTableResponse } from '@/types';

const page = usePage<AppPageProps<{
    datatable: DataTableResponse
}>>();

const datatable = computed(() => page.props.datatable);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Shipments',
        href: '/shipments',
    },
];

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this shipment? This action cannot be undone.')) {
        event.preventDefault();
    }
};

const getStatusColor = (status: string): string => {
    switch (status) {
        case 'Draft':
            return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
        case 'In Progress':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
        case 'Completed':
            return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
        case 'Cancelled':
            return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
        default:
            return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300';
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Shipments" />

        <div class="space-y-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <HeadingSmall
                    title="Shipments"
                    description="Search, edit, or remove shipment records"
                />

                <div class="flex items-center gap-2">
                    <Button as-child>
                        <Link href="/shipments/create">New shipment</Link>
                    </Button>
                </div>
            </div>

            <FlashAlert />

            <DataTable :table="datatable">
                <template #cell-awb="{ row, value }">
                    <Link :href="`/shipments/${row.id}`" class="font-medium text-foreground hover:underline">
                        {{ value }}
                    </Link>
                </template>

                <template #cell-status="{ row, value }">
                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2', getStatusColor(value)]">
                        {{ value }}
                    </span>
                </template>

                <template #cell-shipping_date="{ row, value }">
                    {{ new Date(value).toLocaleDateString() }}
                </template>

                <template #cell-total_weight="{ row, value }">
                    {{ parseFloat(value).toFixed(3) }}
                </template>

                <template #cell-notes="{ row, value }">
                    <span class="max-w-xs block truncate">{{ value || '-' }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="`/shipments/${row.id}/edit`">
                                Edit
                            </Link>
                        </Button>

                        <Button
                            variant="destructive"
                            size="sm"
                            @click="confirmDelete"
                        >
                            Delete
                        </Button>
                    </div>
                </template>

                <template #empty>
                    <div class="flex flex-col items-center justify-center gap-2 py-14 text-center text-sm text-muted-foreground">
                        <p>No shipments found for the current filters.</p>
                        <Button as-child variant="outline" size="sm">
                            <Link href="/shipments/create">Add your first shipment</Link>
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>