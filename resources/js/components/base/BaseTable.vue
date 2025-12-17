<script setup lang="ts">
import { computed, provide, type TableHTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { useTableState, type TableColumn, type TableAction } from '@/composables/useTableState'

export interface BaseTableProps<T> {
  data: T[]
  columns: TableColumn<T>[]
  actions?: TableAction<T>[]
  itemsPerPage?: number
  loading?: boolean
  emptyMessage?: string
  selectable?: boolean
  searchable?: boolean
  sortable?: boolean
  class?: string
  // Allow all standard table attributes
  [key: string]: any
}

const props = withDefaults(defineProps<BaseTableProps<any>>(), {
  actions: () => [],
  itemsPerPage: 10,
  loading: false,
  emptyMessage: 'No data available',
  selectable: false,
  searchable: true,
  sortable: true,
})

const emit = defineEmits<{
  rowClick: [item: any, index: number]
  actionClick: [actionKey: string, item: any, index: number]
  selectionChange: [selectedItems: any[]]
}>()

const tableState = useTableState(props.data, {
  columns: props.columns,
  actions: props.actions,
  itemsPerPage: props.itemsPerPage,
  enableSelection: props.selectable,
  enableSearch: props.searchable,
  enableSort: props.sortable,
})

// Watch for data changes
watch(
  () => props.data,
  (newData) => {
    tableState.setItems(newData)
  },
  { immediate: true, deep: true }
)

// Watch for loading state
watch(
  () => props.loading,
  (loading) => {
    tableState.loading.value = loading
  },
  { immediate: true }
)

// Emit selection changes
watch(
  () => tableState.selectedItems.value,
  (selectedItems) => {
    emit('selectionChange', selectedItems)
  },
  { deep: true }
)

const tableClasses = computed(() =>
  cn('w-full caption-bottom text-sm', props.class)
)

const headerClasses = computed(() =>
  cn('[&_tr]:border-b', {
    'opacity-50': props.loading,
  })
)

const rowClasses = computed(() =>
  cn(
    'border-b transition-colors hover:bg-muted/50 data-[state=selected]:bg-muted',
    {
      'cursor-pointer': !props.loading,
      'cursor-not-allowed opacity-50': props.loading,
    }
  )
)

const handleRowClick = (item: any, index: number) => {
  if (!props.loading) {
    emit('rowClick', item, index)
  }
}

const handleActionClick = (actionKey: string, item: any, index: number, event: Event) => {
  event.stopPropagation()
  emit('actionClick', actionKey, item, index)
}

// Provide table state to child components
provide('tableState', tableState)
</script>

<template>
  <div class="space-y-4">
    <!-- Search and Controls -->
    <div v-if="searchable" class="flex items-center justify-between gap-4">
      <div class="flex items-center gap-2 flex-1 max-w-sm">
        <input
          v-model="tableState.searchQuery.value"
          type="search"
          placeholder="Search..."
          class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
        />
      </div>

      <div class="flex items-center gap-2">
        <slot name="actions" :selected-items="tableState.selectedItems.value" />
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex items-center justify-center py-8">
      <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary" />
      <span class="ml-2 text-sm text-muted-foreground">Loading...</span>
    </div>

    <!-- Empty State -->
    <div
      v-else-if="!loading && tableState.paginatedItems.value.length === 0"
      class="flex flex-col items-center justify-center py-8 text-center"
    >
      <slot name="empty">
        <div class="text-muted-foreground">{{ emptyMessage }}</div>
      </slot>
    </div>

    <!-- Table -->
    <div v-else class="relative w-full overflow-auto">
      <table :class="tableClasses" v-bind="$attrs">
        <thead :class="headerClasses">
          <tr class="border-b">
            <!-- Selection Checkbox -->
            <th v-if="selectable" class="h-12 px-4 text-left align-middle font-medium text-muted-foreground">
              <input
                type="checkbox"
                :checked="tableState.isAllSelected.value"
                :indeterminate="tableState.isIndeterminate.value"
                class="rounded border-border"
                @change="tableState.toggleAllSelection()"
              />
            </th>

            <!-- Column Headers -->
            <th
              v-for="column in columns"
              :key="String(column.key)"
              :style="{ width: column.width }"
              :class="[
                'h-12 px-4 text-left align-middle font-medium text-muted-foreground',
                {
                  'cursor-pointer hover:bg-muted/50': sortableColumns.some(col => col.key === column.key),
                  'text-center': column.align === 'center',
                  'text-right': column.align === 'right',
                }
              ]"
              @click="column.sortable !== false ? tableState.sortBy(column.key) : null"
            >
              <div class="flex items-center gap-1">
                {{ column.label }}
                <div
                  v-if="column.sortable !== false && sortableColumns.some(col => col.key === column.key)"
                  class="flex flex-col"
                >
                  <span
                    :class="[
                      'text-xs',
                      tableState.sortColumn.value === column.key && tableState.sortDirection.value === 'asc'
                        ? 'text-foreground'
                        : 'text-muted-foreground/50'
                    ]"
                  >▲</span>
                  <span
                    :class="[
                      'text-xs -mt-1',
                      tableState.sortColumn.value === column.key && tableState.sortDirection.value === 'desc'
                        ? 'text-foreground'
                        : 'text-muted-foreground/50'
                    ]"
                  >▼</span>
                </div>
              </div>
            </th>

            <!-- Actions Header -->
            <th v-if="actions.length > 0" class="h-12 px-4 text-right align-middle font-medium text-muted-foreground">
              Actions
            </th>
          </tr>
        </thead>

        <tbody>
          <tr
            v-for="(item, index) in tableState.paginatedItems.value"
            :key="index"
            :class="rowClasses"
            :data-state="tableState.selectedItems.value.some(selected => selected === item) ? 'selected' : undefined"
            @click="handleRowClick(item, index)"
          >
            <!-- Selection Checkbox -->
            <td v-if="selectable" class="p-4">
              <input
                type="checkbox"
                :checked="tableState.selectedItems.value.some(selected => selected === item)"
                class="rounded border-border"
                @change="tableState.toggleSelection(item)"
                @click.stop
              />
            </td>

            <!-- Data Cells -->
            <td
              v-for="column in columns"
              :key="String(column.key)"
              :class="[
                'p-4 align-middle',
                {
                  'text-center': column.align === 'center',
                  'text-right': column.align === 'right',
                }
              ]"
            >
              <slot
                :name="`cell-${String(column.key)}`"
                :value="item[column.key]"
                :item="item"
                :index="index"
              >
                {{ tableState.getCellValue(item, column, index) }}
              </slot>
            </td>

            <!-- Actions Cell -->
            <td v-if="actions.length > 0" class="p-4 align-middle text-right">
              <div class="flex items-center justify-end gap-1">
                <template
                  v-for="action in actions.filter(act => tableState.isActionVisible(act.key, item))"
                  :key="action.key"
                >
                  <slot
                    :name="`action-${action.key}`"
                    :action="action"
                    :item="item"
                    :index="index"
                    :disabled="tableState.isActionDisabled(action.key, item)"
                    :onClick="(e) => handleActionClick(action.key, item, index, e)"
                  >
                    <button
                      type="button"
                      :disabled="tableState.isActionDisabled(action.key, item)"
                      :class="[
                        'inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50',
                        {
                          'bg-primary text-primary-foreground hover:bg-primary/90': action.variant === 'default',
                          'bg-destructive text-destructive-foreground hover:bg-destructive/90': action.variant === 'destructive',
                          'border border-input bg-background hover:bg-accent hover:text-accent-foreground': action.variant === 'outline',
                          'bg-secondary text-secondary-foreground hover:bg-secondary/80': action.variant === 'secondary',
                          'hover:bg-accent hover:text-accent-foreground': action.variant === 'ghost',
                          'text-primary underline-offset-4 hover:underline': action.variant === 'link',
                        }
                      ]"
                      :title="action.label"
                      @click="(e) => handleActionClick(action.key, item, index, e)"
                    >
                      <component v-if="action.icon" :is="action.icon" class="h-4 w-4" />
                      <span v-else class="px-2 py-1 text-xs">{{ action.label }}</span>
                    </button>
                  </slot>
                </template>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <slot name="pagination" v-bind="tableState">
      <BaseTablePagination
        v-if="tableState.totalPages.value > 1"
        :current-page="tableState.currentPage.value"
        :total-pages="tableState.totalPages.value"
        :total-items="tableState.items.value.length"
        :items-per-page="itemsPerPage"
        @page-change="tableState.goToPage"
      />
    </slot>
  </div>
</template>