<script setup lang="ts">
import { computed, useAttrs } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ErrorMessage = string | string[] | undefined;

const props = withDefaults(defineProps<{
    name: string;
    label: string;
    defaultValue?: string | number | null;
    placeholder?: string;
    autocomplete?: string;
    required?: boolean;
    type?: string;
    errorMessage?: ErrorMessage;
}>(), {
    placeholder: '',
    autocomplete: 'off',
    required: false,
    type: 'text',
});

const attrs = useAttrs();

const message = computed(() => {
    if (Array.isArray(props.errorMessage)) {
        return props.errorMessage[0];
    }

    return props.errorMessage;
});
</script>

<template>
    <div class="grid gap-2">
        <Label :for="props.name">
            {{ props.label }}
        </Label>
        <Input v-bind="attrs" :id="props.name" :name="props.name" :type="props.type"
            :default-value="props.defaultValue ?? ''" :placeholder="props.placeholder"
            :autocomplete="props.autocomplete" :required="props.required" />
        <InputError :message="message" />
    </div>
</template>
