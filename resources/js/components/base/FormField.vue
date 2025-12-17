<script setup lang="ts">
import { computed, useAttrs } from 'vue'
import { Label } from '@/components/ui/label'
import InputError from '@/components/InputError.vue'
import { cn } from '@/lib/utils'

export interface FormFieldProps {
  name: string
  label?: string
  description?: string
  required?: boolean
  error?: string | string[]
  class?: string
}

const props = withDefaults(defineProps<FormFieldProps>(), {
  required: false,
  class: '',
})

const attrs = useAttrs()

const fieldId = computed(() => {
  return attrs.id as string || `field-${props.name}-${Math.random().toString(36).slice(2, 9)}`
})

const errorMessage = computed(() => {
  if (Array.isArray(props.error)) {
    return props.error[0]
  }
  return props.error
})

const hasError = computed(() => !!errorMessage.value)

const containerClasses = computed(() =>
  cn('space-y-2', props.class)
)
</script>

<template>
  <div :class="containerClasses">
    <Label
      v-if="label"
      :for="fieldId"
      :class="{
        'text-destructive': hasError,
      }"
    >
      {{ label }}
      <span v-if="required" class="text-destructive ml-1">*</span>
    </Label>

    <div>
      <slot
        :id="fieldId"
        :name="name"
        :required="required"
        :has-error="hasError"
        v-bind="attrs"
      />
    </div>

    <p v-if="description && !hasError" class="text-xs text-muted-foreground">
      {{ description }}
    </p>

    <InputError v-if="hasError" :message="errorMessage" />

    <slot name="hint" />
  </div>
</template>