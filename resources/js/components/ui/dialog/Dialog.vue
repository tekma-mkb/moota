<script setup lang="ts">
import { cn } from '@/lib/utils'
import { X } from 'lucide-vue-next'
import { computed, ref, watch, nextTick } from 'vue'

interface DialogProps {
  open?: boolean
  class?: string
}

const props = withDefaults(defineProps<DialogProps>(), {
  open: false
})

const emit = defineEmits<{
  'update:open': [value: boolean]
}>()

const dialogRef = ref<HTMLElement>()
const isOpen = computed({
  get: () => props.open,
  set: (value) => emit('update:open', value)
})

const closeDialog = () => {
  isOpen.value = false
}

// Handle escape key
const handleKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape') {
    closeDialog()
  }
}

// Close when clicking outside
const handleClickOutside = (event: MouseEvent) => {
  if (dialogRef.value && !dialogRef.value.contains(event.target as Node)) {
    closeDialog()
  }
}

watch(isOpen, (newValue) => {
  if (newValue) {
    nextTick(() => {
      document.addEventListener('keydown', handleKeydown)
      document.addEventListener('click', handleClickOutside)
    })
  } else {
    document.removeEventListener('keydown', handleKeydown)
    document.removeEventListener('click', handleClickOutside)
  }
})
</script>

<template>
  <Teleport to="body">
    <div
      v-show="isOpen"
      class="fixed inset-0 z-50 flex items-center justify-center"
      :class="cn(
        'bg-black/80 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0',
        props.class
      )"
      data-state="isOpen ? 'open' : 'closed'"
    >
      <div
        ref="dialogRef"
        class="relative grid w-full max-w-lg gap-4 border bg-background p-6 shadow-lg duration-200 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[state=closed]:slide-out-to-top-2 data-[state=open]:slide-in-from-bottom-2 rounded-lg"
        data-state="isOpen ? 'open' : 'closed'"
      >
        <button
          @click="closeDialog"
          class="absolute right-4 top-4 rounded-sm opacity-70 ring-offset-background transition-opacity hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:pointer-events-none"
        >
          <X class="h-4 w-4" />
          <span class="sr-only">Close</span>
        </button>
        <slot />
      </div>
    </div>
  </Teleport>
</template>
