<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import BaseTable from './BaseTable.vue'
import BaseTablePagination from './BaseTablePagination.vue'
import SearchForm from '@/components/SearchForm.vue'
import BaseButton from './BaseButton.vue'
import { useTableState, type TableColumn, type TableAction } from '@/composables/useTableState'
import { useAsyncState } from '@/composables/useAsyncState'
import { useNotification } from '@/composables/useNotification'

interface DataTableProps<T> {
  fetchFunction: (params: {
    page: number
    perPage: number
    search?: string
    sortBy?: string
    sortDirection?: 'asc' | 'desc'
  }) => Promise<{
    data: T[]
    total: number
    currentPage: number
    perPage: number
  }>
  columns: TableColumn<T>[]
  actions?: TableAction<T>[]
  itemsPerPage?: number
  searchable?: boolean
  sortable?: boolean
  selectable?: boolean
  emptyMessage?: string
  searchPlaceholder?: string
  refreshInterval?: number
}

const props = withDefaults(defineProps<DataTableProps<any>>(), {
  actions: () => [],
  itemsPerPage: 10,
  searchable: true,
  sortable: true,
  selectable: false,
  emptyMessage: 'No data available',
  searchPlaceholder: 'Search...',
  refreshInterval: 0,
})

const emit = defineEmits<{
  rowClick: [item: any, index: number]
  actionClick: [actionKey: string, item: any, index: number]
  selectionChange: [selectedItems: any[]]
  error: [error: Error]
}>()

const { success, error } = useNotification()

// Search state
const searchQuery = ref('')

// Table state
const tableState = useTableState([], {
  columns: props.columns,
  actions: props.actions,
  itemsPerPage: props.itemsPerPage,
  enableSelection: props.selectable,
  enableSearch: props.searchable,
  enableSort: props.sortable,
})

// Async state for data fetching
const {
  loading,
  execute: fetchData,
  error: fetchError
} = useAsyncState(
  async (params: any) => {
    const response = await props.fetchFunction(params)
    tableState.setItems(response.data)
    return response
  },
  {
    immediate: false,
    onError: (err) => {
      error('Failed to load data', err.message)
      emit('error', err)
    }
  }
)

// Computed properties
const selectedItems = computed(() => tableState.selectedItems.value)
const hasSelection = computed(() => selectedItems.value.length > 0)

// Methods
const loadData = (resetPage = false) => {
  if (resetPage) {
    tableState.currentPage.value = 1
  }

  return fetchData({
    page: tableState.currentPage.value,
    perPage: props.itemsPerPage,
    search: props.searchable ? searchQuery.value : undefined,
    sortBy: tableState.sortColumn.value ? String(tableState.sortColumn.value) : undefined,
    sortDirection: tableState.sortDirection.value,
  })
}

const handleSearch = (query: string) => {
  searchQuery.value = query
  tableState.setSearchQuery(query)
  loadData(true)
}

const handlePageChange = (page: number) => {
  tableState.goToPage(page)
  loadData()
}

const handleSort = (column: any) => {
  tableState.sortBy(column)
  loadData()
}

const handleRowClick = (item: any, index: number) => {
  emit('rowClick', item, index)
}

const handleActionClick = (actionKey: string, item: any, index: number) => {
  emit('actionClick', actionKey, item, index)
}

const handleSelectionChange = (selectedItems: any[]) => {
  emit('selectionChange', selectedItems)
}

const refresh = () => {
  return loadData()
}

const bulkAction = async (action: () => Promise<any>) => {
  try {
    await action()
    success('Action completed successfully')
    await refresh()
  } catch (err) {
    error('Action failed', (err as Error).message)
  }
}

// Watch for selection changes
watch(selectedItems, handleSelectionChange)

// Auto-refresh
let refreshTimer: NodeJS.Timeout | null = null

const startAutoRefresh = () => {
  if (props.refreshInterval > 0) {
    refreshTimer = setInterval(() => {
      refresh()
    }, props.refreshInterval)
  }
}

const stopAutoRefresh = () => {
  if (refreshTimer) {
    clearInterval(refreshTimer)
    refreshTimer = null
  }
}

// Lifecycle
onMounted(() => {
  loadData()
  startAutoRefresh()
})

// Watch for search changes
watch(searchQuery, (newQuery) => {
  if (newQuery !== tableState.searchQuery.value) {
    tableState.setSearchQuery(newQuery)
  }
})

// Cleanup
onUnmounted(() => {
  stopAutoRefresh()
})

// Expose methods for parent components
defineExpose({
  refresh,
  loadData,
  clearSelection: () => tableState.clearSelection(),
  selectedItems,
  loading,
})
</script>

<template>
  <div class="space-y-4">
    <!-- Search and Actions -->
    <div v-if="searchable || hasSelection" class="flex items-center justify-between gap-4">
      <div v-if="searchable" class="flex-1 max-w-md">
        <SearchForm
          v-model="searchQuery"
          :placeholder="searchPlaceholder"
          :show-reset="true"
          :busy="loading"
          @search="handleSearch"
          @reset="() => handleSearch('')"
        />
      </div>

      <div class="flex items-center gap-2">
        <slot name="actions" :selected-items="selectedItems" :bulk-action="bulkAction">
          <BaseButton
            v-if="hasSelection"
            variant="outline"
            size="sm"
            @click="tableState.clearSelection()"
          >
            Clear Selection ({{ selectedItems.length }})
          </BaseButton>
        </slot>

        <BaseButton
          variant="outline"
          size="sm"
          :loading="loading"
          @click="refresh"
          title="Refresh data"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
        </BaseButton>
      </div>
    </div>

    <!-- Table -->
    <BaseTable
      :data="tableState.items.value"
      :columns="columns"
      :actions="actions"
      :loading="loading"
      :selectable="selectable"
      :searchable="searchable"
      :sortable="sortable"
      :empty-message="emptyMessage"
      @row-click="handleRowClick"
      @action-click="handleActionClick"
      @selection-change="handleSelectionChange"
    >
      <template v-for="(_, slot) in $slots" #[slot]="scope">
        <slot :name="slot" v-bind="scope" />
      </template>
    </BaseTable>

    <!-- Error Display -->
    <div v-if="fetchError" class="rounded-lg border border-destructive/20 bg-destructive/5 p-4">
      <div class="flex items-start gap-3">
        <svg class="h-5 w-5 text-destructive mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
        <div class="flex-1">
          <h4 class="text-sm font-medium text-destructive">Error Loading Data</h4>
          <p class="text-sm text-destructive/80 mt-1">{{ fetchError.message }}</p>
        </div>
        <BaseButton
          variant="outline"
          size="sm"
          @click="refresh"
        >
          Retry
        </BaseButton>
      </div>
    </div>
  </div>
</template>