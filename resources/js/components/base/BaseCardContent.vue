<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'

export interface BaseCardContentProps {
  class?: string
  // Allow all standard HTML attributes
  [key: string]: any
}

const props = defineProps<BaseCardContentProps>()

const classes = computed(() =>
  cn('pt-0', props.class)
)
</script>

<template>
  <div :class="classes" v-bind="$attrs">
    <slot />
  </div>
</template>