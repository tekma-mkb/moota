<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Form } from '@inertiajs/vue3';
import { Transition } from 'vue';

import type { BreadcrumbItem, DataTableResponse } from '@/types';

interface Props {
    title: string;
    description: string;
    breadcrumbs: BreadcrumbItem[];
    datatable: DataTableResponse;
    createRoute?: string;
    pullRoute?: () => { url: string; form: (data?: any) => any };
    createButtonText?: string;
}

const props = withDefaults(defineProps<Props>(), {
    createButtonText: 'Create',
});

const page = usePage();
const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url);

const confirmDelete = (event: Event) => {
    if (!window.confirm(`Delete this ${props.title.toLowerCase()}? This action cannot be undone.`)) {
        event.preventDefault();
    }
};

defineSlots<{
    'cell-erpnext_docname'(props: { row: any; value: any }): any;
    'cell-name'(props: { row: any; value: any }): any;
    'cell-status'(props: { row: any; value: any }): any;
    'actions'(props: { row: any }): any;
    'empty'(): any;
    [key: string]: any;
}>();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <HeadingSmall
                    :title="title"
                    :description="description"
                />

                <div class="flex items-center gap-2">
                    <!-- ERPNext Pull Button (if route provided) -->
                    <Form
                        v-if="pullRoute"
                        v-bind="pullRoute().form()"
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

                    <!-- Create Button (if route provided) -->
                    <Button v-if="createRoute" as-child>
                        <Link :href="createRoute">{{ createButtonText }} {{ title }}</Link>
                    </Button>
                </div>
            </div>

            <!-- Dynamic Slots for DataTable customization -->
            <slot name="filters"></slot>
            <slot name="alert"></slot>

            <!-- DataTable with all slots forwarded -->
            <slot :datatable="datatable" :confirm-delete="confirmDelete">
                <DataTable :table="datatable">
                    <template v-for="(_, slot) of $slots" #[slot]="scope">
                        <slot :name="slot" v-bind="scope"></slot>
                    </template>
                </DataTable>
            </slot>
        </div>
    </AppLayout>
</template>