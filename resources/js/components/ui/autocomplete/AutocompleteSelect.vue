<script setup lang="ts">
import { Input } from '@/components/ui/input';
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ChevronDown, Loader2, Search, X } from 'lucide-vue-next';

interface Option {
  [key: string]: any;
}

interface Props {
  modelValue: any;
  route: string;
  labelField: string;
  valueField: string;
  placeholder?: string;
  searchParam?: string;
  debounceMs?: number;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...',
  searchParam: 'search',
  debounceMs: 300,
});

const emit = defineEmits<{
  'update:modelValue': [value: any];
}>();

const isOpen = ref(false);
const searchQuery = ref('');
const options = ref<Option[]>([]);
const loading = ref(false);
const selectedLabel = ref('');
const inputRef = ref<HTMLInputElement | null>(null);

const selectedOption = computed(() => {
  if (!props.modelValue) return null;
  return options.value.find(opt => opt[props.valueField] === props.modelValue);
});

const displayValue = computed(() => {
  return selectedLabel.value || searchQuery.value;
});

watch(selectedOption, (option) => {
  selectedLabel.value = option ? option[props.labelField] : '';
});

watch(() => props.modelValue, (newValue) => {
  if (!newValue) {
    selectedLabel.value = '';
    searchQuery.value = '';
  }
});

let searchTimeout: number;
watch(searchQuery, (query) => {
  clearTimeout(searchTimeout);
  if (!query) {
    options.value = [];
    return;
  }

  searchTimeout = window.setTimeout(() => {
    searchOptions(query);
  }, props.debounceMs);
});

async function searchOptions(query: string) {
  loading.value = true;

  try {
    const response = await fetch(`${props.route}?${props.searchParam}=${encodeURIComponent(query)}`);
    const data = await response.json();
    options.value = data.data || data.options || data;
  } catch (error) {
    console.error('Failed to fetch options:', error);
    options.value = [];
  } finally {
    loading.value = false;
  }
}

function selectOption(option: Option) {
  emit('update:modelValue', option[props.valueField]);
  selectedLabel.value = option[props.labelField];
  // searchQuery.value = '';
  isOpen.value = false;
  options.value = [];
}

function clearSelection() {
  emit('update:modelValue', null);
  selectedLabel.value = '';
  searchQuery.value = '';
  options.value = [];
}

function handleFocus() {
  isOpen.value = true;
}

function handleInput(value: string | number | Event) {
  if (typeof value === 'string' || typeof value === 'number') {
    searchQuery.value = String(value);
  } else {
    const target = value.target as HTMLInputElement;
    searchQuery.value = target.value;
  }
  isOpen.value = true;
}
</script>

<template>
  <div class="relative">
    <Popover v-model:open="isOpen">
      <PopoverTrigger as-child>
        <div class="relative">
          <Input
            ref="inputRef"
            :model-value="displayValue"
            :placeholder="placeholder"
            @update:model-value="handleInput($event)"
            @focus="handleFocus"
            class="pr-20"
          />
          <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1">
            <Loader2 v-if="loading" class="h-4 w-4 animate-spin text-muted-foreground" />
            <X
              v-else-if="selectedLabel"
              @click="clearSelection"
              class="h-4 w-4 text-muted-foreground hover:text-foreground cursor-pointer"
            />
            <ChevronDown v-else class="h-4 w-4 text-muted-foreground" />
          </div>
        </div>
      </PopoverTrigger>

      <PopoverContent class="w-[300px] p-0" align="start">
        <div v-if="loading" class="py-8 flex items-center justify-center">
          <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
        </div>

        <div v-else-if="options.length === 0 && searchQuery" class="py-8 text-center text-sm text-muted-foreground">
          <Search class="h-8 w-8 mx-auto mb-2 opacity-50" />
          <p>No results found</p>
        </div>

        <div v-else-if="options.length === 0 && !searchQuery" class="py-8 text-center text-sm text-muted-foreground">
          <Search class="h-8 w-8 mx-auto mb-2 opacity-50" />
          <p>Type to search...</p>
        </div>

        <div v-else class="max-h-[300px] overflow-y-auto">
          <button
            v-for="option in options"
            :key="option[valueField]"
            @click="selectOption(option)"
            class="w-full text-left px-4 py-2 hover:bg-muted transition-colors"
            :class="modelValue === option[valueField] ? 'bg-muted' : ''"
          >
            <div class="flex items-center justify-between">
              <span>{{ option[labelField] }}</span>
              <X
                v-if="modelValue === option[valueField]"
                class="h-3 w-3 text-muted-foreground"
              />
            </div>
          </button>
        </div>
      </PopoverContent>
    </Popover>
  </div>
</template>
