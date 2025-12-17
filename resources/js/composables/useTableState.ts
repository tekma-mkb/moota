import { ref, computed, type Ref } from 'vue'

export interface TableColumn<T> {
  key: keyof T
  label: string
  sortable?: boolean
  searchable?: boolean
  width?: string
  align?: 'left' | 'center' | 'right'
  render?: (value: any, item: T, index: number) => any
}

export interface TableAction<T> {
  key: string
  label: string
  icon?: any
  variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost' | 'link'
  onClick: (item: T, index: number) => void
  disabled?: (item: T) => boolean
  show?: (item: T) => boolean
}

export interface TableState<T> {
  items: Ref<T[]>
  columns: Ref<TableColumn<T>[]>
  actions: Ref<TableAction<T>[]>
  selectedItems: Ref<T[]>
  sortColumn: Ref<keyof T | null>
  sortDirection: Ref<'asc' | 'desc'>
  searchQuery: Ref<string>
  currentPage: Ref<number>
  itemsPerPage: Ref<number>
  filteredItems: Ref<T[]>
  paginatedItems: Ref<T[]>
  totalPages: Ref<number>
  loading: Ref<boolean>
}

/**
 * Composable for managing table state with sorting, filtering, and pagination
 */
export function useTableState<T extends Record<string, any>>(
  initialItems: T[] = [],
  options: {
    columns?: TableColumn<T>[]
    actions?: TableAction<T>[]
    itemsPerPage?: number
    enableSelection?: boolean
    enableSearch?: boolean
    enableSort?: boolean
  } = {}
) {
  const {
    columns = [],
    actions = [],
    itemsPerPage: perPage = 10,
    enableSelection = false,
    enableSearch = true,
    enableSort = true,
  } = options

  // State
  const items = ref<T[]>([...initialItems]) as Ref<T[]>
  const allColumns = ref<TableColumn<T>[]>(columns)
  const allActions = ref<TableAction<T>[]>(actions)
  const selectedItems = ref<T[]>([])
  const sortColumn = ref<keyof T | null>(null)
  const sortDirection = ref<'asc' | 'desc'>('asc')
  const searchQuery = ref('')
  const currentPage = ref(1)
  const loading = ref(false)

  // Computed properties
  const searchableColumns = computed(() =>
    allColumns.value.filter(col => col.searchable !== false)
  )

  const sortableColumns = computed(() =>
    allColumns.value.filter(col => col.sortable !== false)
  )

  const filteredItems = ref<T[]>([...items.value]) as Ref<T[]>

  const sortedItems = computed(() => {
    if (!sortColumn.value || !enableSort) {
      return filteredItems.value
    }

    return [...filteredItems.value].sort((a, b) => {
      const aValue = a[sortColumn.value!]
      const bValue = b[sortColumn.value!]

      if (aValue === null || aValue === undefined) return 1
      if (bValue === null || bValue === undefined) return -1

      let comparison = 0
      if (typeof aValue === 'string' && typeof bValue === 'string') {
        comparison = aValue.localeCompare(bValue)
      } else {
        comparison = aValue > bValue ? 1 : aValue < bValue ? -1 : 0
      }

      return sortDirection.value === 'desc' ? -comparison : comparison
    })
  })

  const totalPages = computed(() =>
    Math.ceil(sortedItems.value.length / perPage)
  )

  const paginatedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage
    const end = start + perPage
    return sortedItems.value.slice(start, end)
  })

  const hasSelection = computed(() => selectedItems.value.length > 0)
  const isAllSelected = computed(() => {
    if (!paginatedItems.value.length) return false
    return paginatedItems.value.every(item =>
      selectedItems.value.some(selected => selected === item)
    )
  })
  const isIndeterminate = computed(() =>
    hasSelection.value && !isAllSelected.value
  )

  // Methods
  const setItems = (newItems: T[]) => {
    items.value = [...newItems]
    applyFilters()
  }

  const applyFilters = () => {
    if (!searchQuery.value || !enableSearch) {
      filteredItems.value = [...items.value]
      return
    }

    const query = searchQuery.value.toLowerCase()

    filteredItems.value = items.value.filter(item => {
      return searchableColumns.value.some(column => {
        const value = item[column.key]
        if (value === null || value === undefined) return false
        return String(value).toLowerCase().includes(query)
      })
    })
  }

  const sortBy = (column: keyof T) => {
    if (!enableSort || !sortableColumns.value.some(col => col.key === column)) {
      return
    }

    if (sortColumn.value === column) {
      sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
    } else {
      sortColumn.value = column
      sortDirection.value = 'asc'
    }
  }

  const toggleSelection = (item: T) => {
    if (!enableSelection) return

    const index = selectedItems.value.findIndex(selected => selected === item)
    if (index === -1) {
      selectedItems.value.push(item)
    } else {
      selectedItems.value.splice(index, 1)
    }
  }

  const toggleAllSelection = () => {
    if (!enableSelection) return

    if (isAllSelected.value) {
      selectedItems.value = []
    } else {
      selectedItems.value = [...paginatedItems.value]
    }
  }

  const clearSelection = () => {
    selectedItems.value = []
  }

  const setSearchQuery = (query: string) => {
    searchQuery.value = query
    currentPage.value = 1
    applyFilters()
  }

  const goToPage = (page: number) => {
    if (page >= 1 && page <= totalPages.value) {
      currentPage.value = page
    }
  }

  const nextPage = () => goToPage(currentPage.value + 1)
  const prevPage = () => goToPage(currentPage.value - 1)
  const firstPage = () => goToPage(1)
  const lastPage = () => goToPage(totalPages.value)

  const executeAction = (actionKey: string, item: T, index: number) => {
    const action = allActions.value.find(a => a.key === actionKey)
    if (action && (!action.show || action.show(item))) {
      action.onClick(item, index)
    }
  }

  const isActionDisabled = (actionKey: string, item: T): boolean => {
    const action = allActions.value.find(a => a.key === actionKey)
    return action ? (action.disabled?.(item) ?? false) : true
  }

  const isActionVisible = (actionKey: string, item: T): boolean => {
    const action = allActions.value.find(a => a.key === actionKey)
    return action ? (!action.show || action.show(item)) : false
  }

  const getCellValue = (item: T, column: TableColumn<T>, index: number) => {
    const value = item[column.key]
    return column.render ? column.render(value, item, index) : value
  }

  const reset = () => {
    selectedItems.value = []
    sortColumn.value = null
    sortDirection.value = 'asc'
    searchQuery.value = ''
    currentPage.value = 1
    applyFilters()
  }

  return {
    // State
    items,
    columns: allColumns,
    actions: allActions,
    selectedItems,
    sortColumn,
    sortDirection,
    searchQuery,
    currentPage,
    itemsPerPage: perPage,
    loading,

    // Computed
    filteredItems,
    sortedItems,
    paginatedItems,
    totalPages,
    hasSelection,
    isAllSelected,
    isIndeterminate,

    // Methods
    setItems,
    applyFilters,
    sortBy,
    toggleSelection,
    toggleAllSelection,
    clearSelection,
    setSearchQuery,
    goToPage,
    nextPage,
    prevPage,
    firstPage,
    lastPage,
    executeAction,
    isActionDisabled,
    isActionVisible,
    getCellValue,
    reset,
  } as TableState<T>
}