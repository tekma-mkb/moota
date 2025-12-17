<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import ErpNextDocumentField from '@/components/ErpNextDocumentField.vue';
import type { Item } from '@/types';
import InputField from "@/components/InputField.vue"

type FormErrors = Record<string, string | string[] | undefined>;

const props = defineProps<{
    errors: FormErrors;
    item?: Partial<Item>;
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
        <div class="space-y-4">
            <ErpNextDocumentField
                document-type="item"
                :value="item?.erpnext_docname"
                :error="resolveError('erpnext_docname')"
            />

            <InputField
                name="name"
                label="Item Name"
                required
                :default-value="item?.name ?? ''"
                placeholder="Item name"
                autocomplete="off"
                :error-message="resolveError('name')"
            />

            <InputField
                name="item_group"
                label="Item Group"
                required
                :default-value="item?.item_group ?? ''"
                placeholder="e.g., Electronics, Clothing, Furniture"
                autocomplete="off"
                :error-message="resolveError('item_group')"
            />

            <div class="grid gap-2">
                <Label for="uom">Unit of Measure (UOM)</Label>
                <Select :name="'uom'" :default-value="item?.uom ?? ''" required>
                    <SelectTrigger>
                        <SelectValue placeholder="Select UOM" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="kg">Kilograms (kg)</SelectItem>
                        <SelectItem value="g">Grams (g)</SelectItem>
                        <SelectItem value="pcs">Pieces (pcs)</SelectItem>
                        <SelectItem value="m">Meters (m)</SelectItem>
                        <SelectItem value="cm">Centimeters (cm)</SelectItem>
                        <SelectItem value="l">Liters (l)</SelectItem>
                        <SelectItem value="ml">Milliliters (ml)</SelectItem>
                        <SelectItem value="box">Box</SelectItem>
                        <SelectItem value="set">Set</SelectItem>
                        <SelectItem value="pair">Pair</SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="resolveError('uom')" />
            </div>
        </div>

        <div class="space-y-4">
            <div class="grid gap-2">
                <Label for="weight">Weight (kg)</Label>
                <InputField
                    name="weight"
                    label=""
                    type="number"
                    step="0.001"
                    min="0"
                    max="999999.999"
                    :default-value="item?.weight ?? ''"
                    placeholder="0.000"
                    :error-message="resolveError('weight')"
                />
                <p class="text-xs text-muted-foreground">
                    Enter weight in kilograms with up to 3 decimal places.
                </p>
            </div>

            <div class="grid gap-4">
                <Label>Dimensions</Label>
                <div class="grid grid-cols-3 gap-4">
                    <InputField
                        name="dimension[length]"
                        label="Length"
                        type="number"
                        step="0.01"
                        min="0"
                        :default-value="item?.dimension?.length ?? ''"
                        placeholder="0.00"
                        :error-message="resolveError('dimension.length')"
                    />
                    <InputField
                        name="dimension[width]"
                        label="Width"
                        type="number"
                        step="0.01"
                        min="0"
                        :default-value="item?.dimension?.width ?? ''"
                        placeholder="0.00"
                        :error-message="resolveError('dimension.width')"
                    />
                    <InputField
                        name="dimension[height]"
                        label="Height"
                        type="number"
                        step="0.01"
                        min="0"
                        :default-value="item?.dimension?.height ?? ''"
                        placeholder="0.00"
                        :error-message="resolveError('dimension.height')"
                    />
                </div>
                <p class="text-xs text-muted-foreground">
                    Enter dimensions in centimeters with up to 2 decimal places.
                </p>
            </div>
        </div>
    </div>
</template>