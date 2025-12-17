<script setup lang="ts">
import { computed } from 'vue'

export interface BaseTablePaginationProps {
  currentPage: number
  totalPages: number
  totalItems: number
  itemsPerPage: number
  maxVisiblePages?: number
  showItemsInfo?: boolean
}

const props = withDefaults(defineProps<BaseTablePaginationProps>(), {
  maxVisiblePages: 5,
  showItemsInfo: true,
})

const emit = defineEmits<{
  pageChange: [page: number]
}>()

const startItem = computed(() => {
  return (props.currentPage - 1) * props.itemsPerPage + 1
})

const endItem = computed(() => {
  return Math.min(props.currentPage * props.itemsPerPage, props.totalItems)
})

const visiblePageRange = computed(() => {
  const { currentPage, totalPages, maxVisiblePages } = props
  let start = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2))
  const end = Math.min(totalPages, start + maxVisiblePages - 1)

  // Adjust start if we're near the end
  if (end - start + 1 < maxVisiblePages) {
    start = Math.max(1, end - maxVisiblePages + 1)
  }

  const range = []
  for (let i = start; i <= end; i++) {
    range.push(i)
  }

  return range
})

const goToPage = (page: number) => {
  if (page >= 1 && page <= props.totalPages && page !== props.currentPage) {
    emit('pageChange', page)
  }
}

const goToFirstPage = () => goToPage(1)
const goToLastPage = () => goToPage(props.totalPages)
const goToPreviousPage = () => goToPage(props.currentPage - 1)
const goToNextPage = () => goToPage(props.currentPage + 1)
</script>

<template>
  <div class="flex items-center justify-between px-2">
    <!-- Items Info -->
    <div v-if="showItemsInfo" class="text-sm text-muted-foreground">
      Showing
      <span class="font-medium">{{ startItem }}</span>
      to
      <span class="font-medium">{{ endItem }}</span>
      of
      <span class="font-medium">{{ totalItems }}</span>
      results
    </div>
    <div v-else />

    <!-- Pagination Controls -->
    <div class="flex items-center space-x-2">
      <!-- First Page -->
      <button
        :disabled="currentPage === 1"
        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-3 py-1 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50"
        @click="goToFirstPage"
        title="First page"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
        </svg>
      </button>

      <!-- Previous Page -->
      <button
        :disabled="currentPage === 1"
        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-3 py-1 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50"
        @click="goToPreviousPage"
        title="Previous page"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
      </button>

      <!-- Page Numbers -->
      <div class="flex items-center space-x-1">
        <button
          v-for="page in visiblePageRange"
          :key="page"
          :class="[
            'inline-flex items-center justify-center rounded-md px-3 py-1 text-sm font-medium transition-colors',
            page === currentPage
              ? 'bg-primary text-primary-foreground border-transparent'
              : 'border border-input bg-background hover:bg-accent hover:text-accent-foreground'
          ]"
          @click="goToPage(page)"
        >
          {{ page }}
        </button>
      </div>

      <!-- Next Page -->
      <button
        :disabled="currentPage === totalPages"
        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-3 py-1 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50"
        @click="goToNextPage"
        title="Next page"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
      </button>

      <!-- Last Page -->
      <button
        :disabled="currentPage === totalPages"
        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-3 py-1 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50"
        @click="goToLastPage"
        title="Last page"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
        </svg>
      </button>
    </div>
  </div>
</template>