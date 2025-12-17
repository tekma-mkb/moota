import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { Customer, Item, Address } from '@/types'

interface EntityState<T> {
  items: T[]
  loading: boolean
  error: string | null
  lastFetched: Date | null
}

export const useCustomersStore = defineStore('customers', () => {
  const state = ref<EntityState<Customer>>({
    items: [],
    loading: false,
    error: null,
    lastFetched: null,
  })

  const isLoading = computed(() => state.value.loading)
  const hasError = computed(() => !!state.value.error)
  const error = computed(() => state.value.error)
  const customers = computed(() => state.value.items)
  const isEmpty = computed(() => state.value.items.length === 0)

  const findById = (id: number) => {
    return state.value.items.find(customer => customer.id === id)
  }

  const findByErpNextDocument = (docname: string) => {
    return state.value.items.find(customer => customer.erpnext_docname === docname)
  }

  const setCustomers = (newCustomers: Customer[]) => {
    state.value.items = newCustomers
    state.value.lastFetched = new Date()
  }

  const addCustomer = (customer: Customer) => {
    const existingIndex = state.value.items.findIndex(c => c.id === customer.id)
    if (existingIndex >= 0) {
      state.value.items[existingIndex] = customer
    } else {
      state.value.items.push(customer)
    }
  }

  const updateCustomer = (id: number, updates: Partial<Customer>) => {
    const index = state.value.items.findIndex(c => c.id === id)
    if (index >= 0) {
      state.value.items[index] = { ...state.value.items[index], ...updates }
    }
  }

  const removeCustomer = (id: number) => {
    const index = state.value.items.findIndex(c => c.id === id)
    if (index >= 0) {
      state.value.items.splice(index, 1)
    }
  }

  const setLoading = (loading: boolean) => {
    state.value.loading = loading
  }

  const setError = (error: string | null) => {
    state.value.error = error
  }

  const clear = () => {
    state.value.items = []
    state.value.loading = false
    state.value.error = null
    state.value.lastFetched = null
  }

  return {
    // State
    isLoading,
    hasError,
    error,
    customers,
    isEmpty,

    // Methods
    findById,
    findByErpNextDocument,
    setCustomers,
    addCustomer,
    updateCustomer,
    removeCustomer,
    setLoading,
    setError,
    clear,
  }
})

export const useItemsStore = defineStore('items', () => {
  const state = ref<EntityState<Item>>({
    items: [],
    loading: false,
    error: null,
    lastFetched: null,
  })

  const isLoading = computed(() => state.value.loading)
  const hasError = computed(() => !!state.value.error)
  const error = computed(() => state.value.error)
  const items = computed(() => state.value.items)
  const isEmpty = computed(() => state.value.items.length === 0)

  const findById = (id: number) => {
    return state.value.items.find(item => item.id === id)
  }

  const findByErpNextDocument = (docname: string) => {
    return state.value.items.find(item => item.erpnext_docname === docname)
  }

  const findByItemGroup = (itemGroup: string) => {
    return state.value.items.filter(item => item.item_group === itemGroup)
  }

  const setItems = (newItems: Item[]) => {
    state.value.items = newItems
    state.value.lastFetched = new Date()
  }

  const addItem = (item: Item) => {
    const existingIndex = state.value.items.findIndex(i => i.id === item.id)
    if (existingIndex >= 0) {
      state.value.items[existingIndex] = item
    } else {
      state.value.items.push(item)
    }
  }

  const updateItem = (id: number, updates: Partial<Item>) => {
    const index = state.value.items.findIndex(i => i.id === id)
    if (index >= 0) {
      state.value.items[index] = { ...state.value.items[index], ...updates }
    }
  }

  const removeItem = (id: number) => {
    const index = state.value.items.findIndex(i => i.id === id)
    if (index >= 0) {
      state.value.items.splice(index, 1)
    }
  }

  const setLoading = (loading: boolean) => {
    state.value.loading = loading
  }

  const setError = (error: string | null) => {
    state.value.error = error
  }

  const clear = () => {
    state.value.items = []
    state.value.loading = false
    state.value.error = null
    state.value.lastFetched = null
  }

  return {
    // State
    isLoading,
    hasError,
    error,
    items,
    isEmpty,

    // Methods
    findById,
    findByErpNextDocument,
    findByItemGroup,
    setItems,
    addItem,
    updateItem,
    removeItem,
    setLoading,
    setError,
    clear,
  }
})

export const useAddressesStore = defineStore('addresses', () => {
  const state = ref<EntityState<Address>>({
    items: [],
    loading: false,
    error: null,
    lastFetched: null,
  })

  const isLoading = computed(() => state.value.loading)
  const hasError = computed(() => !!state.value.error)
  const error = computed(() => state.value.error)
  const addresses = computed(() => state.value.items)
  const isEmpty = computed(() => state.value.items.length === 0)

  const findById = (id: number) => {
    return state.value.items.find(address => address.id === id)
  }

  const findByCustomer = (customerId: number) => {
    return state.value.items.filter(address => address.customer_id === customerId)
  }

  const findByErpNextDocument = (docname: string) => {
    return state.value.items.find(address => address.erpnext_docname === docname)
  }

  const findPrimaryByCustomer = (customerId: number) => {
    return state.value.items.find(address =>
      address.customer_id === customerId && address.is_primary
    )
  }

  const setAddresses = (newAddresses: Address[]) => {
    state.value.items = newAddresses
    state.value.lastFetched = new Date()
  }

  const addAddress = (address: Address) => {
    const existingIndex = state.value.items.findIndex(a => a.id === address.id)
    if (existingIndex >= 0) {
      state.value.items[existingIndex] = address
    } else {
      state.value.items.push(address)
    }
  }

  const updateAddress = (id: number, updates: Partial<Address>) => {
    const index = state.value.items.findIndex(a => a.id === id)
    if (index >= 0) {
      state.value.items[index] = { ...state.value.items[index], ...updates }
    }
  }

  const removeAddress = (id: number) => {
    const index = state.value.items.findIndex(a => a.id === id)
    if (index >= 0) {
      state.value.items.splice(index, 1)
    }
  }

  const setLoading = (loading: boolean) => {
    state.value.loading = loading
  }

  const setError = (error: string | null) => {
    state.value.error = error
  }

  const clear = () => {
    state.value.items = []
    state.value.loading = false
    state.value.error = null
    state.value.lastFetched = null
  }

  return {
    // State
    isLoading,
    hasError,
    error,
    addresses,
    isEmpty,

    // Methods
    findById,
    findByCustomer,
    findByErpNextDocument,
    findPrimaryByCustomer,
    setAddresses,
    addAddress,
    updateAddress,
    removeAddress,
    setLoading,
    setError,
    clear,
  }
})