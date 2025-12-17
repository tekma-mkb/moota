<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'

export interface BaseCardProps {
  variant?: 'default' | 'outline' | 'ghost'
  padding?: 'none' | 'sm' | 'md' | 'lg'
  rounded?: 'none' | 'sm' | 'md' | 'lg'
  shadow?: 'none' | 'sm' | 'md' | 'lg'
  hover?: boolean
  class?: string
  // Allow all standard HTML attributes
  [key: string]: any
}

const props = withDefaults(defineProps<BaseCardProps>(), {
  variant: 'default',
  padding: 'md',
  rounded: 'md',
  shadow: 'sm',
  hover: false,
})

const classes = computed(() => {
  const baseClasses = 'relative'

  const variantClasses = {
    default: 'bg-card text-card-foreground border',
    outline: 'bg-background border-2',
    ghost: 'bg-transparent border-0',
  }

  const paddingClasses = {
    none: '',
    sm: 'p-4',
    md: 'p-6',
    lg: 'p-8',
  }

  const roundedClasses = {
    none: 'rounded-none',
    sm: 'rounded-sm',
    md: 'rounded-md',
    lg: 'rounded-lg',
  }

  const shadowClasses = {
    none: 'shadow-none',
    sm: 'shadow-sm',
    md: 'shadow-md',
    lg: 'shadow-lg',
  }

  const hoverClasses = props.hover ? 'hover:shadow-md transition-shadow' : ''

  return cn(
    baseClasses,
    variantClasses[props.variant],
    paddingClasses[props.padding],
    roundedClasses[props.rounded],
    shadowClasses[props.shadow],
    hoverClasses,
    props.class
  )
})
</script>

<template>
  <div :class="classes" v-bind="$attrs">
    <slot />
  </div>
</template>