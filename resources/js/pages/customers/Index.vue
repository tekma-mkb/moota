<script setup lang="ts">
import CustomerController from '@/actions/App/Http/Controllers/CustomerController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import Pagination from '@/components/Pagination.vue';
import SearchForm from '@/components/SearchForm.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createCustomer, index as indexCustomers, edit as editCustomer, pull as pullCustomers } from '@/routes/customers';
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ExternalLink } from 'lucide-vue-next';

import type { AppPageProps, BreadcrumbItem, Customer, Paginated } from '@/types';


const page = usePage<AppPageProps<{ customers: Paginated<Customer>; filters: { search?: string | null } }>>();

const customers = computed(() => page.props.customers);
const filters = computed(() => page.props.filters ?? {});
const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url);
const search = ref(filters.value.search ?? '');

const getErpNextDocumentUrl = (docname: string) => {
    if (!erpNextBaseUrl.value || !docname) {
        return null;
    }
    return `${erpNextBaseUrl.value}/app/customer/${docname}`;
};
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
        title: 'Customers',
        href: indexCustomers().url,
    },
];

const resultsSummary = computed(() => {
    if (!customers.value) {
        return '';
    }

    if (customers.value.data.length === 0) {
        return activeSearch.value
            ? 'No customers match your filters yet.'
            : 'No customers yet.';
    }

    const from = customers.value.from ?? 0;
    const to = customers.value.to ?? customers.value.data.length;
    return `Showing ${from}–${to} of ${customers.value.total} customers`;
});

const submitSearch = () => {
    router.get(
        indexCustomers().url,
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
    if (!window.confirm('Delete this customer?')) {
        event.preventDefault();
    }
};

</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Customers" />

        <div class="space-y-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <HeadingSmall
                    title="Customers"
                    description="Search, edit, or remove customer records"
                />

                <div class="flex items-center gap-2">
                    <Form
                        v-bind="pullCustomers.form()"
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
                        <Link :href="createCustomer().url">New customer</Link>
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
                label="Search customers"
                placeholder="Search by name, phone, or ERPNext docname"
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
                    v-if="customers.data.length === 0"
                    class="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border/70 bg-muted/30 py-14 text-center text-sm text-muted-foreground"
                >
                    <p>No customers found for the current filters.</p>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="createCustomer().url">Add your first customer</Link>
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
                                    Name
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    Phone
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-widest text-muted-foreground"
                                >
                                    ERPNext docname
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
                                v-for="customer in customers.data"
                                :key="customer.id"
                                class="transition hover:bg-muted/30"
                            >
                                <td class="px-4 py-3 text-sm font-medium text-foreground">
                                    {{ customer.name }}
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    {{ customer.phone }}
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    <div v-if="customer.erpnext_docname" class="flex items-center gap-2">
                                        <span class="font-mono text-xs bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200 px-2 py-1 rounded">
                                            {{ customer.erpnext_docname }}
                                        </span>
                                        <a
                                            v-if="getErpNextDocumentUrl(customer.erpnext_docname)"
                                            :href="getErpNextDocumentUrl(customer.erpnext_docname)"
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
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <Button as-child variant="ghost" size="sm">
                                            <Link :href="editCustomer({ customer: customer.id }).url">
                                                Edit
                                            </Link>
                                        </Button>

                                        <Form
                                            v-bind="CustomerController.destroy.form({
                                                customer: customer.id,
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
                    <Pagination :links="customers.links" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
