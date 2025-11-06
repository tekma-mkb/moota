<script setup lang="ts">
import CustomerController from '@/actions/App/Http/Controllers/CustomerController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import Pagination from '@/components/Pagination.vue';
import SearchForm from '@/components/SearchForm.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createCustomer, index as indexCustomers, edit as editCustomer } from '@/routes/customers';
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import type { AppPageProps, BreadcrumbItem, Customer, Paginated } from '@/types';


const page = usePage<AppPageProps<{ customers: Paginated<Customer>; filters: { search?: string | null } }>>();

const customers = computed(() => page.props.customers);
const filters = computed(() => page.props.filters ?? {});
const search = ref(filters.value.search ?? '');
const activeSearch = computed(() => filters.value.search ?? '');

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

                <Button as-child>
                    <Link :href="createCustomer().url">New customer</Link>
                </Button>
            </div>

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
                                    <span
                                        v-if="customer.erpnext_docname"
                                        class="inline-flex max-w-[12rem] truncate rounded-md bg-muted px-2 py-1 text-xs font-medium uppercase tracking-wide"
                                        :title="customer.erpnext_docname"
                                    >
                                        {{ customer.erpnext_docname }}
                                    </span>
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
