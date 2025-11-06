<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Address } from '@/types';
import InputField from "@/components/InputField.vue"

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
                <select id="customer_id" name="customer_id" :value="props.address?.customer_id" required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm">
                    <option value="" disabled>Select customer...</option>
                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                        {{ customer.name }}
                    </option>
                </select>
                <InputError :message="resolveError('customer_id')" />
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <InputField name="title" label="Title" required
                    :default-value="address?.title ?? ''" placeholder="Head office, Warehouse A, etc."
                    autocomplete="off" :error-message="resolveError('title')" />

                <InputField name="type" label="Type" required
                    :default-value="address?.type ?? ''" placeholder="Billing, Shipping, Pickup..."
                    autocomplete="off" :error-message="resolveError('type')" />
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <InputField name="district" label="District" class="bg-muted/40"
                    :default-value="props.address?.district ?? ''" :error-message="resolveError('district')" />

                <InputField name="city" label="City / Regency" class="bg-muted/40"
                    :default-value="props.address?.city ?? ''" :error-message="resolveError('city')" />

                <InputField name="province" label="Province" class="bg-muted/40"
                    :default-value="props.address?.province ?? ''" :error-message="resolveError('province')" />
            </div>

            <div class="grid gap-2">
                <Label for="detail">Detail</Label>
                <textarea id="detail" name="detail" required
                    class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground min-h-[8rem] w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm"
                    placeholder="Nama jalan, nomor rumah, patokan (diisi otomatis dari pinpoint, silakan sesuaikan)">{{ props.address?.detail }}</textarea>
                <InputError :message="resolveError('detail')" />
            </div>
        </div>

        <div class="grid gap-6">
            <div class="flex items-start gap-3">
                <input type="hidden" name="is_primary" value="0" />
                <Checkbox id="is_primary" name="is_primary" value="1" :default-value="address?.is_primary ?? false" />
                <div class="space-y-1">
                    <Label for="is_primary">Primary address</Label>
                    <p class="text-sm text-muted-foreground">
                        Mark as the main address for this customer.
                    </p>
                    <InputError :message="resolveError('is_primary')" />
                </div>
            </div>

            <InputField name="contact_name" label="Contact name" required
                :default-value="address?.contact_name ?? ''" placeholder="Contact person" autocomplete="off"
                :error-message="resolveError('contact_name')" />

            <InputField name="contact_phone" label="Contact phone" required
                :default-value="address?.contact_phone ?? ''" placeholder="Contact phone number"
                autocomplete="tel" :error-message="resolveError('contact_phone')" />

            <InputField name="notes" label="Notes" required
                :default-value="address?.notes ?? ''" placeholder="Notes for courier or internal use"
                autocomplete="off" :error-message="resolveError('notes')" />
        </div>

        <!-- <div class="hidden"> -->
        <input type="text" name="coordinates[lat]" :value="props.address?.coordinates?.lat ?? ''" />
        <input type="text" name="coordinates[lng]" :value="props.address?.coordinates?.lng ?? ''" />
        <!-- </div> -->
    </div>
</template>
