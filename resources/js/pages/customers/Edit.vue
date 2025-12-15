<script setup lang="ts">
import CustomerController from '@/actions/App/Http/Controllers/CustomerController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { edit as editCustomer, index as indexCustomers } from '@/routes/customers';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ExternalLink } from 'lucide-vue-next';

import type { AppPageProps, BreadcrumbItem, Customer } from '@/types';


const page = usePage<AppPageProps<{ customer: Customer }>>();
const customer = computed(() => page.props.customer);
const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url);

const erpNextDocumentUrl = computed(() => {
    if (!customer.value.erpnext_docname || !erpNextBaseUrl.value) {
        return null;
    }
    return `${erpNextBaseUrl.value}/app/customer/${customer.value.erpnext_docname}`;
});

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: 'Customers',
        href: indexCustomers().url,
    },
    {
        title: `Edit ${customer.value.name}`,
        href: editCustomer({ customer: customer.value.id }).url,
    },
]);

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this customer?')) {
        event.preventDefault();
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Edit ${customer.name}`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    :title="`Edit ${customer.name}`"
                    description="Update customer details or remove the record"
                />

                <Link :href="indexCustomers().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to customers
                </Link>
            </div>

            <Form
                v-bind="CustomerController.update.form({ customer: customer.id })"
                class="space-y-6"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
                        :default-value="customer.name"
                        autocomplete="off"
                        placeholder="Customer name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="phone">Phone</Label>
                    <Input
                        id="phone"
                        name="phone"
                        :default-value="customer.phone"
                        autocomplete="tel"
                        placeholder="Phone number"
                        required
                    />
                    <InputError :message="errors.phone" />
                </div>

                <div class="grid gap-2">
                    <Label for="erpnext_docname">ERPNext Document Name</Label>
                    <div class="flex gap-2">
                        <Input
                            id="erpnext_docname"
                            name="erpnext_docname"
                            :default-value="customer.erpnext_docname ?? ''"
                            autocomplete="off"
                            placeholder="Enter ERPNext document name"
                            class="font-mono"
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
                        Enter the ERPNext document name to link this customer.
                    </p>
                    <InputError :message="errors.erpnext_docname" />
                </div>

                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="processing">Save</Button>

                    <Transition
                        enter-active-class="transition ease-in-out"
                        enter-from-class="opacity-0"
                        leave-active-class="transition ease-in-out"
                        leave-to-class="opacity-0"
                    >
                        <p
                            v-show="recentlySuccessful"
                            class="text-sm text-neutral-600"
                        >
                            Saved.
                        </p>
                    </Transition>
                </div>
            </Form>

            <Form
                v-bind="CustomerController.destroy.form({ customer: customer.id })"
                class="flex justify-end"
                @submit="confirmDelete"
                v-slot="{ processing }"
            >
                <Button type="submit" variant="destructive" :disabled="processing">
                    Delete customer
                </Button>
            </Form>
        </div>
    </AppLayout>
</template>
