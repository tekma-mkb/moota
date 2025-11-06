<script setup lang="ts">
import AddressController from '@/actions/App/Http/Controllers/AddressController';
import AddressFormFields from '@/components/addresses/AddressFormFields.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { edit as editAddress, index as indexAddresses } from '@/routes/addresses';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { Address, AppPageProps, BreadcrumbItem } from '@/types';

type CustomerOption = {
    id: number;
    name: string;
};

const page = usePage<AppPageProps<{ address: Address; customers: CustomerOption[] }>>();

const address = computed(() => page.props.address);
const customers = computed(() => page.props.customers ?? []);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: 'Addresses',
        href: indexAddresses().url,
    },
    {
        title: `Edit ${address.value.title}`,
        href: editAddress({ address: address.value.id }).url,
    },
]);

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this address?')) {
        event.preventDefault();
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Edit ${address.title}`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    :title="`Edit ${address.title}`"
                    description="Update address details or remove the record"
                />

                <Link :href="indexAddresses().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to addresses
                </Link>
            </div>

            <Form
                v-bind="AddressController.update.form({ address: address.id })"
                class="space-y-8"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <AddressFormFields :customers="customers" :errors="errors" :address="address" />

                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="processing">
                        Save
                    </Button>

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
                v-bind="AddressController.destroy.form({ address: address.id })"
                class="flex justify-end"
                @submit="confirmDelete"
                v-slot="{ processing }"
            >
                <Button type="submit" variant="destructive" :disabled="processing">
                    Delete address
                </Button>
            </Form>
        </div>
    </AppLayout>
</template>
