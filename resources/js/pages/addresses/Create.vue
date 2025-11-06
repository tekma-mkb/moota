<script setup lang="ts">
import AddressController from '@/actions/App/Http/Controllers/AddressController';
import AddressFormFields from '@/components/addresses/AddressFormFields.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createAddress, index as indexAddresses } from '@/routes/addresses';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem } from '@/types';

type CustomerOption = {
    id: number;
    name: string;
};

const page = usePage<AppPageProps<{ customers: CustomerOption[] }>>();

const customers = computed(() => page.props.customers ?? []);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Addresses',
        href: indexAddresses().url,
    },
    {
        title: 'Create address',
        href: createAddress().url,
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Create address" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    title="Create address"
                    description="Add a new customer address record"
                />

                <Link :href="indexAddresses().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to addresses
                </Link>
            </div>

            <Form
                v-bind="AddressController.store.form()"
                class="space-y-8"
                v-slot="{ errors, processing }"
            >
                <AddressFormFields :customers="customers" :errors="errors" />

                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="processing">
                        Create
                    </Button>
                </div>
            </Form>
        </div>
    </AppLayout>
</template>
