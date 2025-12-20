<script setup lang="ts">
import DeliveryNoteController from '@/actions/App/Http/Controllers/DeliveryNoteController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import Pagination from '@/components/Pagination.vue';
import SearchForm from '@/components/SearchForm.vue';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createDeliveryNote, index as indexDeliveryNotes, edit as editDeliveryNote, show as showDeliveryNote, pull as pullDeliveryNotes } from '@/routes/delivery-notes';
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ExternalLink } from 'lucide-vue-next';

import type { AppPageProps, BreadcrumbItem, DeliveryNote, Paginated } from '@/types';

const page = usePage<AppPageProps<{
    deliveryNotes: Paginated<DeliveryNote>;
    filters: { search?: string | null; status?: string | null };
    statuses: string[];
}>>();

const deliveryNotes = computed(() => page.props.deliveryNotes);
const filters = computed(() => page.props.filters ?? {});
const statuses = computed(() => page.props.statuses);
const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url);
const search = ref(filters.value.search ?? '');
const status = ref(filters.value.status ?? null);

const getErpNextDocumentUrl = (docname: string) => {
    if (!erpNextBaseUrl.value || !docname) {
        return null;
    }
    return `${erpNextBaseUrl.value}/app/delivery-note/${docname}`;
};

const activeSearch = computed(() => filters.value.search ?? '');
const activeStatus = computed(() => filters.value.status ?? null);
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

watch(
    () => filters.value.status,
    (value) => {
        status.value = value ?? null;
    },
    { immediate: true },
);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Delivery Notes',
        href: indexDeliveryNotes().url,
    },
];

const resultsSummary = computed(() => {
    if (!deliveryNotes.value) {
        return '';
    }

    if (deliveryNotes.value.data.length === 0) {
        return (activeSearch.value || activeStatus.value)
            ? 'No delivery notes match your filters yet.'
            : 'No delivery notes yet.';
    }

    const from = deliveryNotes.value.from ?? 0;
    const to = deliveryNotes.value.to ?? deliveryNotes.value.data.length;
    return `Showing ${from}–${to} of ${deliveryNotes.value.total} delivery notes`;
});

const submitFilters = () => {
    router.get(
        indexDeliveryNotes().url,
        {
            search: search.value || null,
            status: status.value || null
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = null;
    submitFilters();
};

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this delivery note? This action cannot be undone.')) {
        event.preventDefault();
    }
};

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

const getStatusText = (status: string) => {
    return status || 'Unknown';
};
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

            <div class="flex flex-wrap gap-4">
                <SearchForm
                    v-model="search"
                    label="Search delivery notes"
                    placeholder="Search by ERPNext docname or notes"
                    @search="submitFilters"
                    @reset="resetFilters"
                    class="flex-1 min-w-64"
                />

                <div class="space-y-2">
                    <label class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                        Status
                    </label>
                    <Select v-model="status" @update:modelValue="submitFilters">
                        <SelectTrigger class="w-48">
                            <SelectValue placeholder="Filter by status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="null">All statuses</SelectItem>
                            <SelectItem
                                v-for="statusOption in (statuses || [])"
                                :key="statusOption"
                                :value="statusOption"
                            >
                                {{ statusOption }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground">
                <p>{{ resultsSummary }}</p>
                <div v-if="activeSearch || activeStatus" class="flex gap-2">
                    <span
                        v-if="activeSearch"
                        class="rounded-full border border-border px-3 py-1 text-xs uppercase tracking-wide"
                    >
                        Search: "{{ activeSearch }}"
                    </span>
                    <span
                        v-if="activeStatus"
                        class="rounded-full border border-border px-3 py-1 text-xs uppercase tracking-wide"
                    >
                        Status: {{ activeStatus }}
                    </span>
                </div>
            </div>

            <div class="space-y-4">
                <div
                    v-if="deliveryNotes.data.length === 0"
                    class="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border/70 bg-muted/30 py-14 text-center text-sm text-muted-foreground"
                >
                    <p>No delivery notes found for the current filters.</p>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="createDeliveryNote().url">Add your first delivery note</Link>
                    </Button>
                </div>

                <div v-else class="overflow-hidden rounded-xl border border-border/60 bg-card shadow-sm">
                    <table class="min-w-full divide-y divide-border/70">
                        <thead class="bg-muted/60">
                            <tr>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    ERPNext Docname
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    Customer
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    Delivery Date
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    Status
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    Items
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60 bg-background">
                            <tr
                                v-for="deliveryNote in deliveryNotes.data"
                                :key="deliveryNote.id"
                                class="transition hover:bg-muted/30"
                            >
                                <td class="px-4 py-3 text-sm">
                                    <div v-if="deliveryNote.erpnext_docname" class="flex items-center gap-2">
                                        <span class="font-mono text-xs bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200 px-2 py-1 rounded">
                                            {{ deliveryNote.erpnext_docname }}
                                        </span>
                                        <a
                                            v-if="getErpNextDocumentUrl(deliveryNote.erpnext_docname)"
                                            :href="getErpNextDocumentUrl(deliveryNote.erpnext_docname)"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center justify-center rounded-md border border-input bg-background p-1 text-xs font-medium ring-offset-background transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                            title="Open in ERPNext"
                                        >
                                            <ExternalLink class="h-3 w-3" />
                                        </a>
                                    </div>
                                    <span v-else class="italic text-muted-foreground/70">Not synced</span>
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-foreground">
                                    {{ deliveryNote.customer.name }}
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    {{ deliveryNote.delivery_date }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span
                                        :class="getStatusBadgeClass(deliveryNote.status)"
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    >
                                        {{ getStatusText(deliveryNote.status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    {{ deliveryNote.delivery_note_items?.length || 0 }} item{{ (deliveryNote.delivery_note_items?.length || 0) !== 1 ? 's' : '' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <Button as-child variant="ghost" size="sm">
                                            <Link :href="showDeliveryNote({ delivery_note: deliveryNote.id }).url">
                                                View
                                            </Link>
                                        </Button>
                                        <Button as-child variant="ghost" size="sm">
                                            <Link :href="editDeliveryNote({ delivery_note: deliveryNote.id }).url">
                                                Edit
                                            </Link>
                                        </Button>

                                        <Form
                                            v-bind="DeliveryNoteController.destroy.form({
                                                delivery_note: deliveryNote.id,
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
                    <Pagination :links="deliveryNotes.links" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>