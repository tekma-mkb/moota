<script setup lang="ts">
import { computed, useAttrs, type InputHTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'

export interface BaseInputProps {
  modelValue?: string | number
  label?: string
  error?: string | string[]
  description?: string
  required?: boolean
  loading?: boolean
  leftIcon?: any
  rightIcon?: any
  placeholder?: string
  type?: string
  autocomplete?: string
  disabled?: boolean
  id?: string
  class?: string
  // Allow all standard input attributes
  [key: string]: any
}

const props = withDefaults(defineProps<BaseInputProps>(), {
  modelValue: '',
  required: false,
  loading: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
  blur: [event: FocusEvent]
  focus: [event: FocusEvent]
  keydown: [event: KeyboardEvent]
}>()

const attrs = useAttrs()

const errorMessage = computed(() => {
  if (Array.isArray(props.error)) {
    return props.error[0]
  }
  return props.error
})

const hasError = computed(() => !!errorMessage.value)

const inputId = computed(() => {
  return attrs.id as string || `input-${Math.random().toString(36).slice(2, 9)}`
})

const classes = computed(() =>
  cn(
    'flex h-10 w-full rounded-md border bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
    {
      'border-destructive focus-visible:ring-destructive': hasError.value,
      'border-input': !hasError.value,
      'pl-10': props.leftIcon,
      'pr-10': props.rightIcon,
      'pl-3': !props.leftIcon,
      'pr-3': !props.rightIcon,
    },
    props.class
  )
)

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement
  const value = props.type === 'number' ? Number(target.value) || 0 : target.value
  emit('update:modelValue', value)
}

const handleBlur = (event: FocusEvent) => {
  emit('blur', event)
}

const handleFocus = (event: FocusEvent) => {
  emit('focus', event)
}

const handleKeydown = (event: KeyboardEvent) => {
  emit('keydown', event)
}
</script>

<template>
  <div class="space-y-2">
    <label
      v-if="label"
      :for="inputId"
      class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70"
    >
      {{ label }}
      <span v-if="required" class="text-destructive ml-1">*</span>
    </label>

    <div class="relative">
      <div v-if="leftIcon" class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">
        <component :is="leftIcon" class="h-4 w-4" />
      </div>

      <input
        :id="inputId"
        :class="classes"
        :value="modelValue"
        :required="required"
        :disabled="disabled || loading"
        :placeholder="placeholder"
        :type="type"
        :autocomplete="autocomplete"
        v-bind="attrs"
        @input="handleInput"
        @blur="handleBlur"
        @focus="handleFocus"
        @keydown="handleKeydown"
      />

      <div v-if="loading" class="absolute right-3 top-1/2 transform -translate-y-1/2">
        <div class="h-4 w-4 animate-spin rounded-full border-2 border-primary border-t-transparent" />
      </div>

      <div v-else-if="rightIcon" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">
        <component :is="rightIcon" class="h-4 w-4" />
      </div>
    </div>

    <p v-if="description && !hasError" class="text-xs text-muted-foreground">
      {{ description }}
    </p>

    <p v-if="hasError" class="text-xs text-destructive">
      {{ errorMessage }}
    </p>
  </div>
</template>