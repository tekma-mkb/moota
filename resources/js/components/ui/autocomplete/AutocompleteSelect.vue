<script setup lang="ts">
import { Input } from '@/components/ui/input'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import { computed, ref, watch } from 'vue'
import { ChevronDown, Loader2, Search, X } from 'lucide-vue-next'

interface Option {
  [key: string]: any
}

interface Props {
  modelValue: any
  route: string
  labelField: string
  valueField: string
  placeholder?: string
  searchParam?: string
  debounceMs?: number
  disabled?: boolean
  options?: Option[] // lookup only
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

/* ----------------------------------------
   Core state (HEADLESS)
---------------------------------------- */
const isOpen = ref(false)
const isSearching = ref(false)
const query = ref('')
const selectedLabel = ref('')
const apiOptions = ref<Option[]>([])
const loading = ref(false)

/* ----------------------------------------
   Selected option (lookup only)
---------------------------------------- */
const selectedOption = computed(() => {
  if (!props.modelValue) return null

  const normalize = (v: any) =>
    isNaN(Number(v)) ? v : Number(v)

  const value = normalize(props.modelValue)

  return (
    apiOptions.value.find(o => normalize(o[props.valueField]) === value) ||
    props.options?.find(o => normalize(o[props.valueField]) === value) ||
    null
  )
})

/* ----------------------------------------
   Sync label from selected option
---------------------------------------- */
watch(selectedOption, (opt) => {
  if (opt && !isSearching.value) {
    selectedLabel.value = opt[props.labelField]
  }
})

/* ----------------------------------------
   Input value (HEADLESS)
---------------------------------------- */
const inputValue = computed(() => {
  return isSearching.value ? query.value : selectedLabel.value
})

/* ----------------------------------------
   Debounced search
---------------------------------------- */
let searchTimeout: number | null = null

watch(query, (q) => {
  if (!isSearching.value) return

  if (searchTimeout) clearTimeout(searchTimeout)

  searchTimeout = window.setTimeout(() => {
    fetchOptions(q)
    searchTimeout = null
  }, props.debounceMs)
})

/* ----------------------------------------
   API fetch
---------------------------------------- */
async function fetchOptions(q = '') {
  loading.value = true

  try {
    const url = q
      ? `${props.route}?${props.searchParam}=${encodeURIComponent(q)}`
      : props.route

    const res = await fetch(url)
    const data = await res.json()

    apiOptions.value = data.data || data.options || data
  } catch (e) {
    console.error('Fetch failed:', e)
    apiOptions.value = []
  } finally {
    loading.value = false
  }
}

/* ----------------------------------------
   Event handlers
---------------------------------------- */
function onFocus() {
  if (!apiOptions.value.length) {
    fetchOptions('')
  }
}

function onInput(val: string | number | Event) {
  const value =
    typeof val === 'string' || typeof val === 'number'
      ? String(val)
      : (val.target as HTMLInputElement).value

  if (!isSearching.value) {
    isSearching.value = true
    query.value = ''
    emit('update:modelValue', null)
  }

  query.value = value
  isOpen.value = true
}

function selectOption(opt: Option) {
  emit('update:modelValue', opt[props.valueField])
  selectedLabel.value = opt[props.labelField]
  isSearching.value = false
  query.value = ''
  isOpen.value = false
}

function clearSelection() {
  emit('update:modelValue', null)
  selectedLabel.value = ''
  query.value = ''
  isSearching.value = false
  // apiOptions.value = []
}

/* ----------------------------------------
   Reset from outside
---------------------------------------- */
watch(() => props.modelValue, (v) => {
  if (!v) {
    selectedLabel.value = ''
    query.value = ''
    isSearching.value = false
    // apiOptions.value = []
  }
})
</script>

<template>
  <div class="relative">
    {{ disabled }}
    <Popover v-model:open="isOpen">
      <PopoverTrigger as-child>
        <div class="relative">
          <Input
            :value="inputValue"
            :placeholder="placeholder"
            :disabled="disabled"
            @focus="onFocus"
            @input="onInput"
            class="pr-20"
          />

          <div
            class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1"
          >
            <Loader2
              v-if="loading"
              class="h-4 w-4 animate-spin text-muted-foreground"
            />

            <X
              v-else-if="selectedLabel && !disabled"
              @click="clearSelection"
              class="h-4 w-4 cursor-pointer text-muted-foreground hover:text-foreground"
            />

            <ChevronDown
              v-else
              class="h-4 w-4 text-muted-foreground"
            />
          </div>
        </div>
      </PopoverTrigger>

      <PopoverContent class="w-[300px] p-0" align="start">
        <!-- Loading -->
        <div v-if="loading" class="py-8 flex justify-center">
          <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
        </div>

        <!-- Empty -->
        <div
          v-else-if="apiOptions.length === 0"
          class="py-8 text-center text-sm text-muted-foreground"
        >
          <Search class="h-8 w-8 mx-auto mb-2 opacity-50" />
          <p>Type to search…</p>
        </div>

        <!-- Results -->
        <div v-else class="max-h-[300px] overflow-y-auto">
          <button
            v-for="opt in apiOptions"
            :key="opt[valueField]"
            @click="selectOption(opt)"
            class="w-full px-4 py-2 text-left hover:bg-muted transition-colors"
            :class="modelValue === opt[valueField] ? 'bg-muted' : ''"
          >
            {{ opt[labelField] }}
          </button>
        </div>
      </PopoverContent>
    </Popover>
  </div>
</template>
