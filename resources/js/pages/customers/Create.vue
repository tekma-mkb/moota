<script setup lang="ts">
import CustomerController from '@/actions/App/Http/Controllers/CustomerController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createCustomer, index as indexCustomers } from '@/routes/customers';
import { Form, Head, Link } from '@inertiajs/vue3';

import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Customers',
        href: indexCustomers().url,
    },
    {
        title: 'Create customer',
        href: createCustomer().url,
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Create customer" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    title="Create customer"
                    description="Add a new customer record"
                />

                <Link :href="indexCustomers().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to customers
                </Link>
            </div>

            <Form
                v-bind="CustomerController.store.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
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
                        autocomplete="tel"
                        placeholder="Phone number"
                        required
                    />
                    <InputError :message="errors.phone" />
                </div>

                <div class="grid gap-2">
                    <Label for="erpnext_docname">ERPNext Document Name</Label>
                    <Input
                        id="erpnext_docname"
                        name="erpnext_docname"
                        autocomplete="off"
                        placeholder="Enter ERPNext document name"
                        class="font-mono"
                    />
                    <p class="text-xs text-muted-foreground">
                        Enter the ERPNext document name to link this customer.
                    </p>
                    <InputError :message="errors.erpnext_docname" />
                </div>

                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="processing">
                        Create
                    </Button>
                </div>
            </Form>
        </div>
    </AppLayout>
</template>
