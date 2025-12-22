<script setup lang="ts">
import { ref, watch } from 'vue'

interface Props {
  modelValue?: string
  placeholder?: string
  isLoading?: boolean
  debounceMs?: number
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...',
  isLoading: false,
  debounceMs: 300,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const searchValue = ref(props.modelValue || '')
const isFocused = ref(false)

// Debounced emit function
const debouncedEmit = (() => {
  let timeout: number | null = null
  
  return (value: string) => {
    if (timeout) clearTimeout(timeout)
    timeout = setTimeout(() => {
      emit('update:modelValue', value)
    }, props.debounceMs)
  }
})()

function onInput(event: Event) {
  const target = event.target as HTMLInputElement
  searchValue.value = target.value
  debouncedEmit(target.value)
}

function onFocus() {
  isFocused.value = true
}

function onBlur() {
  isFocused.value = false
}

// Watch for external prop changes
watch(() => props.modelValue, (newValue: string | undefined) => {
  if (newValue !== searchValue.value) {
    searchValue.value = newValue || ''
  }
})
</script>

<template>
  <div class="relative">
    <div class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center">
      <svg
        v-if="isLoading"
        class="h-5 w-5 animate-spin text-gray-400"
        xmlns="http://www.w3.org/2000/svg"
        fill="none"
        viewBox="0 0 24 24"
      >
        <circle
          class="opacity-25"
          cx="12"
          cy="12"
          r="10"
          stroke="currentColor"
          stroke-width="4"
        ></circle>
        <path
          class="opacity-75"
          fill="currentColor"
          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
        ></path>
      </svg>
      <svg
        v-else
        class="h-5 w-5 text-gray-400"
        xmlns="http://www.w3.org/2000/svg"
        fill="none"
        viewBox="0 0 24 24"
        stroke="currentColor"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
        />
      </svg>
    </div>
    
    <input
      :value="searchValue"
      :placeholder="placeholder"
      type="text"
      class="block w-full pl-10 pr-3 text-sm border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-gray-300"
      @input="onInput"
      @focus="onFocus"
      @blur="onBlur"
    />
  </div>
</template>
