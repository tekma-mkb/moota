<script setup lang="ts">
import DeliveryNoteController from '@/actions/App/Http/Controllers/DeliveryNoteController';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as indexDeliveryNotes } from '@/routes/delivery-notes';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Plus, Trash2 } from 'lucide-vue-next';

import type { BreadcrumbItem, Customer, Address, Item } from '@/types';

const page = usePage<{
    customers: Customer[];
    addresses: Address[];
    items: Item[];
    statuses: string[];
}>();

const customers = computed(() => page.props.customers);
const addresses = computed(() => page.props.addresses);
const items = computed(() => page.props.items);
const statuses = computed(() => page.props.statuses);

const selectedCustomerId = ref<number | null>(null);
const filteredAddresses = computed(() => {
    if (!selectedCustomerId.value) return addresses.value;
    return addresses.value.filter(address => address.customer_id === selectedCustomerId.value);
});

const deliveryNoteItems = ref([
    { item_id: null as number | null, quantity: 1, description: '' }
]);

const addItem = () => {
    deliveryNoteItems.value.push({ item_id: null, quantity: 1, description: '' });
};

const removeItem = (index: number) => {
    if (deliveryNoteItems.value.length > 1) {
        deliveryNoteItems.value.splice(index, 1);
    }
};

const getItemName = (itemId: number | null) => {
    if (!itemId) return '';
    const item = items.value.find(i => i.id === itemId);
    return item ? item.name : '';
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Delivery Notes',
        href: indexDeliveryNotes().url,
    },
    {
        title: 'Create delivery note',
        href: '#',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Create delivery note" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <HeadingSmall
                    title="Create delivery note"
                    description="Add a new delivery note record"
                />

                <Link :href="indexDeliveryNotes().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                    Back to delivery notes
                </Link>
            </div>

            <Form
                v-bind="DeliveryNoteController.store.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-6 md:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="customer_id">Customer</Label>
                        <Select name="customer_id" required @update:modelValue="selectedCustomerId = $event">
                            <SelectTrigger>
                                <SelectValue placeholder="Select customer" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="customer in customers"
                                    :key="customer.id"
                                    :value="customer.id.toString()"
                                >
                                    {{ customer.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.customer_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="shipping_address_id">Shipping Address</Label>
                        <Select name="shipping_address_id" required>
                            <SelectTrigger>
                                <SelectValue placeholder="Select shipping address" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="address in filteredAddresses"
                                    :key="address.id"
                                    :value="address.id.toString()"
                                >
                                    {{ address.title }} - {{ address.type }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.shipping_address_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="status">Status</Label>
                        <Select name="status" required>
                            <SelectTrigger>
                                <SelectValue placeholder="Select status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="status in statuses"
                                    :key="status"
                                    :value="status"
                                >
                                    {{ status }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.status" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="delivery_date">Delivery Date</Label>
                        <Input
                            id="delivery_date"
                            name="delivery_date"
                            type="date"
                            required
                        />
                        <InputError :message="errors.delivery_date" />
                    </div>

                    <div class="grid gap-2 md:col-span-2">
                        <Label for="erpnext_docname">ERPNext Document Name</Label>
                        <Input
                            id="erpnext_docname"
                            name="erpnext_docname"
                            placeholder="Enter ERPNext document name"
                            class="font-mono"
                        />
                        <p class="text-xs text-muted-foreground">
                            Enter the ERPNext document name to link this delivery note.
                        </p>
                        <InputError :message="errors.erpnext_docname" />
                    </div>

                    <div class="grid gap-2 md:col-span-2">
                        <Label for="notes">Notes</Label>
                        <Textarea
                            id="notes"
                            name="notes"
                            placeholder="Enter any additional notes"
                            rows="3"
                        />
                        <InputError :message="errors.notes" />
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <Label>Items</Label>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addItem"
                            class="flex items-center gap-2"
                        >
                            <Plus class="h-4 w-4" />
                            Add Item
                        </Button>
                    </div>

                    <div class="space-y-4">
                        <div
                            v-for="(item, index) in deliveryNoteItems"
                            :key="index"
                            class="grid gap-4 md:grid-cols-[1fr,120px,1fr,auto] items-start p-4 border border-border/60 rounded-lg"
                        >
                            <input
                                type="hidden"
                                :name="`items[${index}][item_id]`"
                                :value="item.item_id || ''"
                            />
                            <input
                                type="hidden"
                                :name="`items[${index}][quantity]`"
                                :value="item.quantity || 1"
                            />
                            <input
                                type="hidden"
                                :name="`items[${index}][description]`"
                                :value="item.description || ''"
                            />

                            <div class="grid gap-2">
                                <Label :for="`item_${index}`">Item</Label>
                                <Select
                                    :model-value="item.item_id?.toString()"
                                    @update:modelValue="item.item_id = $event ? parseInt($event) : null"
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Select item" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="itemOption in items"
                                            :key="itemOption.id"
                                            :value="itemOption.id.toString()"
                                        >
                                            {{ itemOption.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`quantity_${index}`">Quantity</Label>
                                <Input
                                    :id="`quantity_${index}`"
                                    v-model.number="item.quantity"
                                    type="number"
                                    min="1"
                                    placeholder="1"
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`description_${index}`">Description</Label>
                                <Input
                                    :id="`description_${index}`"
                                    v-model="item.description"
                                    placeholder="Optional description"
                                />
                            </div>

                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="removeItem(index)"
                                :disabled="deliveryNoteItems.length === 1"
                                class="mt-6"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>

                    <InputError :message="errors['items']" />
                    <InputError :message="errors['items.0.item_id']" />
                    <InputError :message="errors['items.0.quantity']" />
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