<script setup lang="ts">
import { computed, watch } from 'vue';
import BaseButton from '@/components/base/BaseButton.vue';
import BaseInput from '@/components/base/BaseInput.vue';
import { useDebouncedSearch } from '@/composables/useAsyncState';

const search = defineModel<string>({ default: '' });

interface Props {
  placeholder?: string;
  label?: string | null;
  searchText?: string;
  resetText?: string;
  showReset?: boolean;
  busy?: boolean;
  inputId?: string;
  debounceMs?: number;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search…',
  label: null,
  searchText: 'Search',
  resetText: 'Reset',
  showReset: true,
  busy: false,
  inputId: undefined,
  debounceMs: 300,
});

const emit = defineEmits<{
  search: [query: string];
  reset: [];
}>();

const {
  query,
  loading,
  setQuery,
  clearSearch
} = useDebouncedSearch(
  async (query: string) => {
    emit('search', query);
    return query;
  },
  props.debounceMs
);

// Keep v-model in sync
watch(search, (newValue) => {
  if (newValue !== query.value) {
    setQuery(newValue);
  }
});

watch(query, (newValue) => {
  if (newValue !== search.value) {
    search.value = newValue;
  }
});

const handleReset = () => {
  if (props.showReset) {
    clearSearch();
    emit('reset');
  }
};

const canReset = computed(() => props.showReset && !!query.value);
const isBusy = computed(() => props.busy || loading.value);
</script>

<template>
    <div class="rounded-xl border border-border/60 bg-card/60 shadow-sm backdrop-blur">
        <div class="flex w-full flex-col gap-4 p-4 md:flex-row md:items-center">
            <div class="flex-1">
                <BaseInput
                    v-model="search"
                    :label="label"
                    :placeholder="placeholder"
                    type="search"
                    autocomplete="off"
                    :loading="loading"
                    :input-id="inputId"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2 md:justify-end">
                <BaseButton
                    type="submit"
                    :loading="isBusy"
                    :disabled="isBusy"
                    @click="() => emit('search', query)"
                >
                    {{ searchText }}
                </BaseButton>

                <BaseButton
                    v-if="showReset"
                    type="button"
                    variant="outline"
                    :disabled="!canReset"
                    @click="handleReset"
                >
                    {{ resetText }}
                </BaseButton>

                <slot name="actions" />
            </div>
        </div>
    </div>
</template>
