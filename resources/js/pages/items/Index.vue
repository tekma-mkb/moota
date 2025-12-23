<script setup lang="ts">
import ItemController from '@/actions/App/Http/Controllers/ItemController';
import DataTable from '@/components/DataTable.vue';
import FlashAlert from '@/components/FlashAlert.vue';
import ErpNextDocname from '@/components/ErpNextDocname.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createItem, index as indexItems, edit as editItem, pull as pullItems } from '@/routes/items';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem, DataTableResponse } from '@/types';

const page = usePage<AppPageProps<{
    datatable: DataTableResponse
}>>();

const datatable = computed(() => page.props.datatable);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Items',
        href: indexItems().url,
    },
];

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this item? This action cannot be undone.')) {
        event.preventDefault();
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Items" />

        <div class="space-y-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <HeadingSmall
                    title="Items"
                    description="Search, edit, or remove item records"
                />

                <div class="flex items-center gap-2">
                    <Form
                        v-bind="pullItems.form()"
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
                        <Link :href="createItem().url">New item</Link>
                    </Button>
                </div>
            </div>

            <FlashAlert />

            <DataTable :table="datatable">
                <template #cell-erpnext_docname="{ row, value }">
                    <ErpNextDocname :docname="value" doctype="item" />
                </template>

                <template #cell-name="{ row, value }">
                    <span class="font-medium text-foreground">{{ value }}</span>
                </template>

                <template #cell-weight="{ row, value }">
                    <span class="text-muted-foreground">{{ value ? `${value} kg` : '-' }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="editItem({ item: row.id }).url">
                                Edit
                            </Link>
                        </Button>

                        <Form
                            v-bind="ItemController.destroy.form({
                                item: row.id,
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
                        <p>No items found for the current filters.</p>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="createItem().url">Add your first item</Link>
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>