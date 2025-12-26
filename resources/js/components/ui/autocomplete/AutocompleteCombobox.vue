<script setup lang="ts">
import { Check, ChevronsUpDown, Loader2 } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import {
  Command,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandItem,
  CommandList,
} from '@/components/ui/command';
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover';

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
  disabled?: boolean;
  options?: Option[]
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...',
  searchParam: 'search',
  debounceMs: 300,
  disabled: false,
});

const emit = defineEmits<{
  'update:modelValue': [value: any];
}>();

const open = ref(false);
const searchQuery = ref('');
const options = ref<Option[]>([]);
const loading = ref(false);
const hasLoadedInitial = ref(false);

const selectedOption = computed(() => {
  if (!props.modelValue || !options.value.length) return null;
  const normalizedValue = isNaN(Number(props.modelValue))
    ? props.modelValue
    : Number(props.modelValue);

  return options.value.find(opt => opt[props.valueField] === normalizedValue) || null;
});

const shouldShowEmptyState = computed(() => {
  return loading.value || (!options.value.length && searchQuery.value);
});

watch(() => props.modelValue, (newValue) => {
  if (!newValue) {
    searchQuery.value = '';
  }
});

let searchTimeout: number | null = null;
watch(searchQuery, (query) => {
  if (searchTimeout !== null) {
    clearTimeout(searchTimeout);
  }

  searchTimeout = window.setTimeout(() => {
    searchOptions(query);
    searchTimeout = null;
  }, props.debounceMs);
});
watch(() => props.options, (newOptions) => {
  if (newOptions?.length) {
    options.value = newOptions;
    hasLoadedInitial.value = true;
  }
}, { immediate: true });
async function searchOptions(query: string) {
  loading.value = true;

  try {
    const url = query
      ? `${props.route}?${props.searchParam}=${encodeURIComponent(query)}`
      : props.route;

    const response = await fetch(url);
    const data = await response.json();
    options.value = data.data || data.options || data;
    hasLoadedInitial.value = true;
  } catch (error) {
    console.error('Failed to fetch options:', error);
    options.value = [];
  } finally {
    loading.value = false;
  }
}

function selectValue(selectedValue: string) {
  emit('update:modelValue', selectedValue);
  open.value = false;
}
</script>

<template>
  <Popover v-model:open="open">
    <PopoverTrigger as-child>
      <Button
        variant="outline"
        role="combobox"
        :aria-expanded="open"
        :disabled="disabled"
        class="w-full justify-between"
        @click="() => {
          if (!hasLoadedInitial && options.length === 0) {
            searchOptions('');
          }
        }"
      >
        <span v-if="selectedOption" class="truncate">{{ selectedOption[labelField] }}</span>
        <span v-else class="text-muted-foreground">{{ placeholder }}</span>
        <ChevronsUpDown class="opacity-50" />
      </Button>
    </PopoverTrigger>
    <PopoverContent class="w-full p-0">
      <Command>
        <CommandInput
          v-model="searchQuery"
          :placeholder="placeholder"
          class="h-9"
        />
        <CommandList>
          <CommandEmpty v-if="shouldShowEmptyState">
            <div class="py-4 flex items-center justify-center">
              <Loader2 v-if="loading" class="h-4 w-4 animate-spin text-muted-foreground" />
              <span v-else class="text-sm text-muted-foreground">
                {{ !options.length && searchQuery ? 'No results found.' : 'Type to search...' }}
              </span>
            </div>
          </CommandEmpty>
          <CommandGroup>
            <CommandItem
              v-for="option in options"
              :key="option[valueField]"
              :value="String(option[valueField])"
              @select="(ev) => {
                selectValue(ev.detail.value as string)
              }"
            >
              {{ option[labelField] }}
              <Check
                :class="cn(
                  'ml-auto h-4 w-4',
                  modelValue === option[valueField] ? 'opacity-100' : 'opacity-0',
                )"
              />
            </CommandItem>
          </CommandGroup>
        </CommandList>
      </Command>
    </PopoverContent>
  </Popover>
</template>
