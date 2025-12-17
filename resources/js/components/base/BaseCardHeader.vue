<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'

export interface BaseCardHeaderProps {
  title?: string
  description?: string
  action?: any
  class?: string
  // Allow all standard HTML attributes
  [key: string]: any
}

const props = defineProps<BaseCardHeaderProps>()

const classes = computed(() =>
  cn('flex items-center justify-between space-y-0 pb-6', props.class)
)
</script>

<template>
  <div :class="classes" v-bind="$attrs">
    <div class="space-y-1">
      <h3 v-if="title" class="text-2xl font-semibold leading-none tracking-tight">
        {{ title }}
      </h3>
      <p v-if="description" class="text-sm text-muted-foreground">
        {{ description }}
      </p>
    </div>

    <div v-if="$slots.action || action" class="flex items-center space-x-2">
      <slot name="action">
        <component :is="action" v-if="action" />
      </slot>
    </div>
  </div>
</template>