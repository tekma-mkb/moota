<script setup lang="ts">
import DeliveryNoteController from '@/actions/App/Http/Controllers/DeliveryNoteController';
import DataTable from '@/components/DataTable.vue';
import FlashAlert from '@/components/FlashAlert.vue';
import ErpNextDocname from '@/components/ErpNextDocname.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createDeliveryNote, index as indexDeliveryNotes, edit as editDeliveryNote, show as showDeliveryNote, pull as pullDeliveryNotes } from '@/routes/delivery-notes';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem, DataTableResponse } from '@/types';

const page = usePage<AppPageProps<{
    datatable: DataTableResponse
}>>();
const datatable = computed(() => page.props.datatable);
const activeStatus = computed(() => datatable.value.filters?.status ?? null);

const getStatusBadgeClass = (status: string) => {
    switch (status) {
        case 'Completed':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200';
        case 'To Bill':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200';
        case 'Return Issued':
            return 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-200';
        case 'Cancelled':
            return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200';
        case 'Closed':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200';
        case 'Draft':
        default:
            return 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-200';
    }
};

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this delivery note? This action cannot be undone.')) {
        event.preventDefault();
    }
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Delivery Notes',
        href: indexDeliveryNotes().url,
    },
];

</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Delivery Notes" />

        <div class="space-y-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <HeadingSmall
                    title="Delivery Notes"
                    description="Search, edit, or remove delivery note records"
                />

                <div class="flex items-center gap-2">
                    <Form
                        v-bind="pullDeliveryNotes.form()"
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
                        <Link :href="createDeliveryNote().url">New delivery note</Link>
                    </Button>
                </div>
            </div>

            <FlashAlert />

            <DataTable :table="datatable">
                <template #cell-erpnext_docname="{ row, value }">
                    <ErpNextDocname :docname="value" doctype="delivery-note" />
                </template>

                <template #cell-customer_name="{ row, value }">
                    <span class="font-medium text-foreground">{{ value }}</span>
                </template>

                <template #cell-status="{ row, value }">
                    <span
                        :class="getStatusBadgeClass(value)"
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                    >
                        {{ value || 'Unknown' }}
                    </span>
                </template>

                <template #cell-items_count="{ row, value }">
                    <span class="text-muted-foreground">{{ value }} item{{ value !== 1 ? 's' : '' }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="showDeliveryNote({ delivery_note: row.id }).url">
                                View
                            </Link>
                        </Button>
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="editDeliveryNote({ delivery_note: row.id }).url">
                                Edit
                            </Link>
                        </Button>

                        <Form
                            v-bind="DeliveryNoteController.destroy.form({
                                delivery_note: row.id,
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
                        <p>No delivery notes found for the current filters.</p>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="createDeliveryNote().url">Add your first delivery note</Link>
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>