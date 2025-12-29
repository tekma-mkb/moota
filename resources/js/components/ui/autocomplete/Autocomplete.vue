<script setup lang="ts">
import { Check, ChevronsUpDown, Loader2, X } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'
import { useDebounceFn } from '@vueuse/core'
import { Button } from '@/components/ui/button'
import {
  Command,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandItem,
  CommandList,
} from '@/components/ui/command'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import { cn } from '@/lib/utils'

export interface Option {
  [key: string]: any
}

interface Props {
  modelValue: any
  route?: string
  labelField: string
  valueField: string
  placeholder?: string
  searchParam?: string
  debounceMs?: number
  disabled?: boolean
  onSearch?: (query: string) => Promise<Option[]>
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...',
  searchParam: 'search',
  disabled: false,
  debounceMs: 300,
})

const emit = defineEmits<{
  'update:modelValue': [value: any]
}>()

const open = ref(false)
const searchQuery = ref('')
const apiOptions = ref<Option[]>([])
const loading = ref(false)
const selected = ref<Option|null>(null)

const selectedLabel = computed(() => {
  return selected.value?.[props.labelField] || props.placeholder
})

watch(() => props.modelValue, (newValue) => {
  // Clear selection if modelValue is null
  if (!newValue) {
    searchQuery.value = ''
  }
}, { immediate: true })

const filteredOptions = computed(() => {
  if (!searchQuery.value) return apiOptions.value

  const query = searchQuery.value.toLowerCase()
  return apiOptions.value.filter(option => {
    const label = String(option[props.labelField] || '').toLowerCase()
    return label.includes(query)
  })
})

const debounceSearch = useDebounceFn(() => {
  if(searchQuery.value == '') return
  fetchOptions(searchQuery.value)
}, props.debounceMs, { maxWait: 1000 })

watch(searchQuery, debounceSearch)

async function fetchOptions(q = '') {
  loading.value = true

  try {
    if (props.onSearch) {
      apiOptions.value = await props.onSearch(q)
    } else if (props.route) {
      const url = q
        ? `${props.route}?${props.searchParam}=${encodeURIComponent(q)}`
        : props.route

      const res = await fetch(url)
      const data = await res.json()

      apiOptions.value = data.data || data.options || data
    } else {
      console.warn('Autocomplete: Either route or onSearch prop must be provided')
      apiOptions.value = []
    }
  } catch (e) {
    console.error('Fetch failed:', e)
    apiOptions.value = []
  } finally {
    loading.value = false
  }
}

function handleSelect(option: Option) {
  const newValue = option[props.valueField]
  emit('update:modelValue', newValue)
  selected.value = option
  searchQuery.value = ''
  open.value = false
}

function clearSelection(event: Event) {
  event?.stopPropagation()
  emit('update:modelValue', null)
  searchQuery.value = ''
  selected.value = null
}

function onFocus() {
  if (!apiOptions.value.length && !loading.value) {
    fetchOptions('')
  }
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
        @click="onFocus"
      >
        <span class="truncate">{{ selectedLabel }}</span>
        <div class="flex items-center gap-1">
          <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
          <button
            v-else-if="selected && !disabled"
            @click="clearSelection"
            class="h-4 w-4 opacity-50 hover:opacity-100 flex items-center justify-center"
            type="button"
          >
            <X class="h-4 w-4" />
          </button>
          <ChevronsUpDown v-else class="h-4 w-4 opacity-50" />
        </div>
      </Button>
    </PopoverTrigger>
    <PopoverContent class="w-full p-0" align="start">
      <Command>
        <CommandInput
          v-model="searchQuery"
          :placeholder="placeholder"
        />
        <CommandList>
          <CommandEmpty v-if="!loading">
            No results found.
          </CommandEmpty>
          <CommandEmpty v-else>
            <div class="flex items-center justify-center py-4">
              <Loader2 class="h-4 w-4 animate-spin" />
              <span class="ml-2">Loading...</span>
            </div>
          </CommandEmpty>
          <CommandGroup>
            <CommandItem
              v-for="option in filteredOptions"
              :key="option[valueField]"
              :value="String(option[valueField])"
              @select="() => handleSelect(option)"
            >
              <Check
                :class="cn(
                  'mr-2 h-4 w-4',
                  selected?.[valueField] === option[valueField] ? 'opacity-100' : 'opacity-0',
                )"
              />
              {{ option[labelField] }}
            </CommandItem>
          </CommandGroup>
        </CommandList>
      </Command>
    </PopoverContent>
  </Popover>
</template>
