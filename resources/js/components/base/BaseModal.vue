<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'

export interface BaseModalProps {
  modelValue: boolean
  title?: string
  description?: string
  size?: 'sm' | 'md' | 'lg' | 'xl' | 'full'
  closable?: boolean
  persistent?: boolean
  showCloseButton?: boolean
  maxWidth?: string
}

const props = withDefaults(defineProps<BaseModalProps>(), {
  size: 'md',
  closable: true,
  persistent: false,
  showCloseButton: true,
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  close: []
  open: []
  closed: []
}>()

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value)
})

const modalRef = ref<HTMLElement>()
const contentRef = ref<HTMLElement>()

// Size classes
const sizeClasses = computed(() => {
  const sizeMap = {
    sm: 'max-w-md',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
    xl: 'max-w-4xl',
    full: 'max-w-full mx-4',
  }
  return sizeMap[props.size]
})

const modalClasses = computed(() => [
  'fixed inset-0 z-50 flex items-center justify-center',
  'p-4 transition-all duration-300',
  props.showCloseButton ? 'pt-16' : 'pt-4'
])

const overlayClasses = computed(() => [
  'fixed inset-0 z-40 bg-black/50 transition-opacity duration-300',
  isOpen.value ? 'opacity-100' : 'opacity-0'
])

const contentClasses = computed(() => [
  'relative z-50 w-full',
  sizeClasses.value,
  'bg-background border rounded-lg shadow-lg',
  'transform transition-all duration-300',
  isOpen.value ? 'scale-100 opacity-100' : 'scale-95 opacity-0',
  props.maxWidth ? `max-w-[${props.maxWidth}]` : ''
])

// Close modal
const close = () => {
  if (props.closable && !props.persistent) {
    isOpen.value = false
    emit('close')
  }
}

// Handle escape key
const handleKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape') {
    close()
  }
}

// Handle overlay click
const handleOverlayClick = (event: MouseEvent) => {
  if (event.target === event.currentTarget && !props.persistent) {
    close()
  }
}

// Focus management
const focusContent = async () => {
  if (contentRef.value) {
    await nextTick()
    const focusableElement = contentRef.value.querySelector(
      'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
    ) as HTMLElement
    focusableElement?.focus()
  }
}

// Watch for open state changes
watch(isOpen, (newValue) => {
  if (newValue) {
    document.addEventListener('keydown', handleKeydown)
    document.body.style.overflow = 'hidden'
    nextTick(() => focusContent())
    emit('open')
  } else {
    document.removeEventListener('keydown', handleKeydown)
    document.body.style.overflow = ''
    emit('closed')
  }
})

// Cleanup on unmount
onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown)
  document.body.style.overflow = ''
})
</script>

<template>
  <Teleport to="body">
    <Transition name="modal-overlay">
      <div v-if="isOpen" :class="overlayClasses" @click="handleOverlayClick" />
    </Transition>

    <Transition name="modal-content">
      <div v-if="isOpen" :class="modalClasses" ref="modalRef">
        <div :class="contentClasses" ref="contentRef">
          <!-- Close Button -->
          <button
            v-if="showCloseButton && closable"
            type="button"
            class="absolute right-4 top-4 rounded-sm opacity-70 ring-offset-background transition-opacity hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:pointer-events-none"
            @click="close"
            aria-label="Close modal"
          >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>

          <!-- Header -->
          <div v-if="title || description || $slots.header" class="px-6 py-4 border-b">
            <slot name="header">
              <div class="space-y-1">
                <h2 v-if="title" class="text-lg font-semibold leading-none tracking-tight">
                  {{ title }}
                </h2>
                <p v-if="description" class="text-sm text-muted-foreground">
                  {{ description }}
                </p>
              </div>
            </slot>
          </div>

          <!-- Content -->
          <div class="px-6 py-4 max-h-[calc(100vh-200px)] overflow-y-auto">
            <slot />
          </div>

          <!-- Footer -->
          <div v-if="$slots.footer" class="px-6 py-4 border-t bg-muted/30">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-overlay-enter-active,
.modal-overlay-leave-active {
  transition: opacity 0.3s ease;
}

.modal-overlay-enter-from,
.modal-overlay-leave-to {
  opacity: 0;
}

.modal-content-enter-active,
.modal-content-leave-active {
  transition: all 0.3s ease;
}

.modal-content-enter-from,
.modal-content-leave-to {
  opacity: 0;
  transform: scale(0.95);
}
</style>