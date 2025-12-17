import { ref, computed, type Ref } from 'vue'

export interface AsyncStateOptions<T> {
  immediate?: boolean
  onSuccess?: (data: T) => void
  onError?: (error: Error) => void
  resetOnExecute?: boolean
}

export interface AsyncState<T> {
  data: Ref<T | null>
  error: Ref<Error | null>
  loading: Ref<boolean>
  success: Ref<boolean>
  execute: (...args: any[]) => Promise<T | null>
  reset: () => void
}

/**
 * Composable for handling async operations with loading states and error handling
 */
export function useAsyncState<T>(
  asyncFunction: (...args: any[]) => Promise<T>,
  options: AsyncStateOptions<T> = {}
): AsyncState<T> {
  const {
    immediate = false,
    onSuccess,
    onError,
    resetOnExecute = true,
  } = options

  const data = ref<T | null>(null) as Ref<T | null>
  const error = ref<Error | null>(null) as Ref<Error | null>
  const loading = ref(false)
  const success = computed(() => !loading.value && !error.value && data.value !== null)

  const execute = async (...args: any[]): Promise<T | null> => {
    loading.value = true
    error.value = null

    if (resetOnExecute) {
      data.value = null
    }

    try {
      const result = await asyncFunction(...args)
      data.value = result
      onSuccess?.(result)
      return result
    } catch (err) {
      const errorObj = err instanceof Error ? err : new Error(String(err))
      error.value = errorObj
      onError?.(errorObj)
      return null
    } finally {
      loading.value = false
    }
  }

  const reset = () => {
    data.value = null
    error.value = null
    loading.value = false
  }

  // Execute immediately if specified
  if (immediate) {
    execute()
  }

  return {
    data,
    error,
    loading,
    success,
    execute,
    reset,
  }
}

/**
 * Composable for handling pagination with async state
 */
export function useAsyncPagination<T>(
  fetchFunction: (page: number, perPage: number, ...args: any[]) => Promise<{
    data: T[]
    total: number
    currentPage: number
    perPage: number
  }>,
  options: AsyncStateOptions<{
    data: T[]
    total: number
    currentPage: number
    perPage: number
  }> & {
    perPage?: number
  } = {}
) {
  const { perPage = 10 } = options

  const currentPage = ref(1)
  const lastPage = ref(1)

  const asyncState = useAsyncState(
    async (page: number, ...args: any[]) => {
      const result = await fetchFunction(page, perPage, ...args)
      lastPage.value = Math.ceil(result.total / perPage)
      currentPage.value = result.currentPage
      return result
    },
    {
      ...options,
      immediate: true,
    }
  )

  const items = computed(() => asyncState.data.value?.data || [])
  const total = computed(() => asyncState.data.value?.total || 0)

  const goToPage = (page: number) => {
    if (page >= 1 && page <= lastPage.value) {
      currentPage.value = page
      return asyncState.execute(page)
    }
    return Promise.resolve(null)
  }

  const nextPage = () => goToPage(currentPage.value + 1)
  const prevPage = () => goToPage(currentPage.value - 1)
  const firstPage = () => goToPage(1)
  const lastPageAction = () => goToPage(lastPage.value)

  const refresh = () => goToPage(currentPage.value)

  return {
    // Data
    items,
    total,
    currentPage,
    lastPage,

    // Async state
    ...asyncState,

    // Pagination methods
    goToPage,
    nextPage,
    prevPage,
    firstPage,
    lastPage: lastPageAction,
    refresh,
  }
}

/**
 * Composable for managing search state with debouncing
 */
export function useDebouncedSearch<T>(
  searchFunction: (query: string) => Promise<T>,
  delay = 300
) {
  const query = ref('')
  const debouncedQuery = ref('')
  const searchTimeout = ref<NodeJS.Timeout>()

  const searchState = useAsyncState(
    async (q: string) => {
      if (!q.trim()) return null
      return searchFunction(q)
    }
  )

  const setQuery = (newQuery: string) => {
    query.value = newQuery

    if (searchTimeout.value) {
      clearTimeout(searchTimeout.value)
    }

    searchTimeout.value = setTimeout(() => {
      debouncedQuery.value = newQuery
      if (newQuery.trim()) {
        searchState.execute(newQuery)
      } else {
        searchState.reset()
      }
    }, delay)
  }

  const clearSearch = () => {
    setQuery('')
    searchState.reset()
  }

  return {
    query,
    debouncedQuery,
    ...searchState,
    setQuery,
    clearSearch,
  }
}