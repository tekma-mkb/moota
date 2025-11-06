<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Address } from '@/types';
import { Select } from 'reka-ui/namespaced';
import { computed, } from 'vue';

type CustomerOption = {
    id: number;
    name: string;
};

type FormErrors = Record<string, string | string[] | undefined>;

const props = defineProps<{
    customers: CustomerOption[];
    errors: FormErrors;
    address?: Partial<Address>;
}>();




const resolveError = (key: string): string | undefined => {
    const value = props.errors[key];

    if (Array.isArray(value)) {
        return value[0];
    }

    return value ?? undefined;
};

</script>

<template>
    <div class="grid gap-8 lg:grid-cols-2">
        <div class="grid gap-6">

            <div class="grid gap-2">
                <Label for="customer_id">Customer</Label>
                <select
                    id="customer_id"
                    name="customer_id"
                    :value="props.address?.customer_id"
                    required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm"
                >
                    <option value="" disabled>Select customer...</option>
                    <option
                        v-for="customer in customers"
                        :key="customer.id"
                        :value="customer.id"
                    >
                        {{ customer.name }}
                    </option>
                </select>
                <InputError :message="resolveError('customer_id')" />
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="title">Title</Label>
                    <Input
                        id="title"
                        name="title"
                        :default-value="address?.title ?? ''"
                        autocomplete="off"
                        placeholder="Head office, Warehouse A, etc."
                        required
                    />
                    <InputError :message="resolveError('title')" />
                </div>

                <div class="grid gap-2">
                    <Label for="type">Type</Label>
                    <Input
                        id="type"
                        name="type"
                        :default-value="address?.type ?? ''"
                        autocomplete="off"
                        placeholder="Billing, Shipping, Pickup..."
                        required
                    />
                    <InputError :message="resolveError('type')" />
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <div class="grid gap-2">
                    <Label>District</Label>
                    <Input
                        :default-value="props.address?.district ?? ''"
                        name="district"
                        class="bg-muted/40"
                    />
                    <InputError :message="resolveError('district')" />
                </div>

                <div class="grid gap-2">
                    <Label>City / Regency</Label>
                    <Input
                        :default-value="props.address?.city ?? ''"
                        class="bg-muted/40"
                        name="city"
                    />
                    <InputError :message="resolveError('city')" />
                </div>

                <div class="grid gap-2">
                    <Label>Province</Label>
                    <Input
                        :default-value="props.address?.province ?? ''"
                        class="bg-muted/40"
                        name="province"
                    />
                    <InputError :message="resolveError('province')" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="detail">Detail</Label>
                <textarea
                    id="detail"
                    name="detail"
                    required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground min-h-[8rem] w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm"
                    placeholder="Nama jalan, nomor rumah, patokan (diisi otomatis dari pinpoint, silakan sesuaikan)"
                >{{ props.address?.detail }}</textarea>
                <InputError :message="resolveError('detail')" />
            </div>
        </div>

        <div class="grid gap-6">
            <div class="flex items-start gap-3">
                <input type="hidden" name="is_primary" value="0" />
                <Checkbox
                    id="is_primary"
                    name="is_primary"
                    value="1"
                    :default-value="address?.is_primary ?? false"
                />
                <div class="space-y-1">
                    <Label for="is_primary">Primary address</Label>
                    <p class="text-sm text-muted-foreground">
                        Mark as the main address for this customer.
                    </p>
                    <InputError :message="resolveError('is_primary')" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="contact_name">Contact name</Label>
                <Input
                    id="contact_name"
                    name="contact_name"
                    :default-value="address?.contact_name ?? ''"
                    autocomplete="off"
                    placeholder="Contact person"
                    required
                />
                <InputError :message="resolveError('contact_name')" />
            </div>

            <div class="grid gap-2">
                <Label for="contact_phone">Contact phone</Label>
                <Input
                    id="contact_phone"
                    name="contact_phone"
                    :default-value="address?.contact_phone ?? ''"
                    autocomplete="tel"
                    placeholder="Contact phone number"
                    required
                />
                <InputError :message="resolveError('contact_phone')" />
            </div>

            <div class="grid gap-2">
                <Label for="notes">Notes</Label>
                <Input
                    id="notes"
                    name="notes"
                    :default-value="address?.notes ?? ''"
                    autocomplete="off"
                    placeholder="Notes for courier or internal use"
                    required
                />
                <InputError :message="resolveError('notes')" />
            </div>
        </div>

        <!-- <div class="hidden"> -->
            <input
                type="text"
                name="coordinates[lat]"
                :value="props.address?.coordinates?.lat ?? ''"
            />
            <input
                type="text"
                name="coordinates[lng]"
                :value="props.address?.coordinates?.lng ?? ''"
            />
        <!-- </div> -->
    </div>
</template>
