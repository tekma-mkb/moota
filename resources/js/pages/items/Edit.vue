<script setup lang="ts">
import ItemController from '@/actions/App/Http/Controllers/ItemController';
import ItemFormFields from '@/components/items/ItemFormFields.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { edit as editItem, index as indexItems } from '@/routes/items';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem, Item } from '@/types';

const page = usePage<AppPageProps<{ item: Item }>>();
const item = computed(() => page.props.item);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: 'Items',
        href: indexItems().url,
    },
    {
        title: `Edit ${item.value.name}`,
        href: editItem({ item: item.value.id }).url,
    },
]);

const confirmDelete = (event: Event) => {
    if (!window.confirm('Delete this item?')) {
        event.preventDefault();
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Edit ${item.name}`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    :title="`Edit ${item.name}`"
                    description="Update item details or remove the record"
                />

                <Link :href="indexItems().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to items
                </Link>
            </div>

            <Form
                v-bind="ItemController.update.form({ item: item.id })"
                class="space-y-8"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <ItemFormFields :errors="errors" :item="item" />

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
                v-bind="ItemController.destroy.form({ item: item.id })"
                class="flex justify-end"
                @submit="confirmDelete"
                v-slot="{ processing }"
            >
                <Button type="submit" variant="destructive" :disabled="processing">
                    Delete item
                </Button>
            </Form>
        </div>
    </AppLayout>
</template>