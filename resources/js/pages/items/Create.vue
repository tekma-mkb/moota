<script setup lang="ts">
import ItemController from '@/actions/App/Http/Controllers/ItemController';
import ItemFormFields from '@/components/items/ItemFormFields.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createItem, index as indexItems } from '@/routes/items';
import { Form, Head, Link } from '@inertiajs/vue3';

import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Items',
        href: indexItems().url,
    },
    {
        title: 'Create item',
        href: createItem().url,
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Create item" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    title="Create item"
                    description="Add a new item record"
                />

                <Link :href="indexItems().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to items
                </Link>
            </div>

            <Form
                v-bind="ItemController.store.form()"
                class="space-y-8"
                v-slot="{ errors, processing }"
            >
                <ItemFormFields :errors="errors" />

                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="processing">
                        Create
                    </Button>
                </div>
            </Form>
        </div>
    </AppLayout>
</template>