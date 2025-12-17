<script setup lang="ts">
import BaseInput from '@/components/base/BaseInput.vue';
import FormField from '@/components/base/FormField.vue';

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
    description?: string;
    class?: string;
    modelValue?: string | number;
}>(), {
    placeholder: '',
    autocomplete: 'off',
    required: false,
    type: 'text',
    class: '',
});

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
}>();

const handleInput = (value: string | number) => {
  emit('update:modelValue', value);
};
</script>

<template>
    <FormField
        :name="name"
        :label="label"
        :required="required"
        :error="errorMessage"
        :description="description"
        :class="class"
    >
        <template #default="{ id, hasError }">
            <BaseInput
                :id="id"
                :name="name"
                :type="type"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :required="required"
                :default-value="defaultValue"
                :model-value="modelValue"
                :class="{ 'border-destructive': hasError }"
                @update:model-value="handleInput"
            />
        </template>

        <template #hint>
            <slot name="hint" />
        </template>
    </FormField>
</template>
