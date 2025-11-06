<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { computed } from 'vue';

const search = defineModel<string>({ default: '' });

const props = withDefaults(
    defineProps<{
        placeholder?: string;
        label?: string | null;
        searchText?: string;
        resetText?: string;
        showReset?: boolean;
        busy?: boolean;
        inputId?: string;
    }>(),
    {
        placeholder: 'Search…',
        label: null,
        searchText: 'Search',
        resetText: 'Reset',
        showReset: true,
        busy: false,
        inputId: undefined,
    },
);

const emit = defineEmits<{
    search: [];
    reset: [];
}>();

const generatedId = `search-${Math.random().toString(36).slice(2, 9)}`;
const inputId = computed(() => props.inputId ?? generatedId);
const canReset = computed(() => props.showReset && !!search.value);

const handleSubmit = () => {
    emit('search');
};

const handleReset = () => {
    if (props.showReset) {
        search.value = '';
        emit('reset');
    }
};
</script>

<template>
    <div class="rounded-xl border border-border/60 bg-card/60 shadow-sm backdrop-blur">
        <form
            class="flex w-full flex-col gap-4 p-4 md:flex-row md:items-center"
            @submit.prevent="handleSubmit"
        >
            <div class="flex-1">
                <label
                    v-if="label"
                    class="sr-only"
                    :for="inputId"
                >
                    {{ label }}
                </label>
                <Input
                    :id="inputId"
                    v-model="search"
                    type="search"
                    :placeholder="placeholder"
                    autocomplete="off"
                    class="h-10"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2 md:justify-end">
                <Button type="submit" :disabled="busy">
                    {{ searchText }}
                </Button>
                <Button
                    v-if="showReset"
                    type="button"
                    variant="outline"
                    :disabled="!canReset"
                    @click="handleReset"
                >
                    {{ resetText }}
                </Button>

                <slot name="actions" />
            </div>
        </form>
    </div>
</template>
