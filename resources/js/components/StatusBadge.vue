<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  label: string
  color?: string
  size?: 'sm' | 'md' | 'lg'
}

const props = withDefaults(defineProps<Props>(), {
  color: 'gray',
  size: 'md',
})

const colorClasses: Record<string, string> = {
  gray: 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300',
  blue: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
  green: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
  yellow: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
  red: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
  indigo: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-300',
  purple: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300',
  pink: 'bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-300',
}

const sizeClasses: Record<string, string> = {
  sm: 'px-2 py-0.5 text-xs font-medium',
  md: 'px-2.5 py-0.5 text-sm font-medium',
  lg: 'px-3 py-1 text-sm font-medium',
}

const badgeClass = computed(() => {
  return [
    'inline-flex items-center rounded-full',
    colorClasses[props.color] || colorClasses.gray,
    sizeClasses[props.size],
  ]
})
</script>

<template>
  <span :class="badgeClass">
    {{ label }}
  </span>
</template>
