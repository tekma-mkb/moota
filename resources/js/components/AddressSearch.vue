<script setup lang="ts">
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { computed, ref, watch } from 'vue'
import { debounce } from 'lodash-es'

interface Customer {
  id: number
  name: string
}

interface Address {
  id: number
  customer_id: number
  title: string
  type: string
  address: string
  contact_name?: string
  contact_phone?: string
}

interface Props {
  modelValue?: number | null
  customerId?: number | null
  customers: Customer[]
  addresses: Address[]
  placeholder?: string
  disabled?: boolean
}

interface Emits {
  (e: 'update:modelValue', value: number | null): void
  (e: 'customer-change', value: number | null): void
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Select address',
  disabled: false
})

const emit = defineEmits<Emits>()

const searchQuery = ref('')
const isSearching = ref(false)

// Filter addresses based on customer and search query
const filteredAddresses = computed(() => {
  let addresses = props.addresses

  // Filter by customer if specified
  if (props.customerId) {
    addresses = addresses.filter(addr => addr.customer_id === props.customerId)
  }

  // Filter by search query if provided
  if (searchQuery.value.trim()) {
    const query = searchQuery.value.toLowerCase()
    addresses = addresses.filter(addr => 
      addr.title.toLowerCase().includes(query) ||
      addr.type.toLowerCase().includes(query) ||
      addr.address.toLowerCase().includes(query) ||
      (addr.contact_name && addr.contact_name.toLowerCase().includes(query))
    )
  }

  return addresses
})

// Debounced search function
const debouncedSearch = debounce((query: string) => {
  searchQuery.value = query
  isSearching.value = false
}, 300)

// Handle search input
const onSearch = (event: Event) => {
  const target = event.target as HTMLInputElement
  isSearching.value = true
  debouncedSearch(target.value)
}

// Handle address selection
const onSelect = (value: string) => {
  const addressId = value ? parseInt(value) : null
  emit('update:modelValue', addressId)
}

// Watch customer changes to reset search
watch(() => props.customerId, () => {
  searchQuery.value = ''
})

// Watch model value changes to update search
watch(() => props.modelValue, (newValue) => {
  if (!newValue) {
    searchQuery.value = ''
  } else {
    // Optional: Show current address in search
    const currentAddress = props.addresses.find(addr => addr.id === newValue)
    if (currentAddress) {
      searchQuery.value = currentAddress.title
    }
  }
})
</script>

<template>
  <div class="space-y-2">
    <Label v-if="$slots.label">
      <slot name="label" />
    </Label>
    
    <!-- Search Input -->
    <div class="relative">
      <Input
        :value="searchQuery"
        @input="onSearch"
        :placeholder="placeholder"
        :disabled="disabled"
        class="pr-8"
      />
      <div 
        v-if="isSearching" 
        class="absolute right-2 top-1/2 transform -translate-y-1/2"
      >
        <div class="animate-spin h-4 w-4 border-2 border-primary border-t-transparent rounded-full"></div>
      </div>
    </div>

    <!-- Address Selection -->
    <Select
      :model-value="modelValue?.toString()"
      @update:modelValue="onSelect"
      :disabled="disabled"
    >
      <SelectTrigger>
        <SelectValue placeholder="Select address" />
      </SelectTrigger>
      <SelectContent>
        <SelectItem
          v-for="address in filteredAddresses"
          :key="address.id"
          :value="address.id.toString()"
        >
          <div class="flex flex-col">
            <span class="font-medium">{{ address.title }} - {{ address.type }}</span>
            <span class="text-sm text-muted-foreground">{{ address.address }}</span>
            <span 
              v-if="address.contact_name" 
              class="text-xs text-muted-foreground"
            >
              Contact: {{ address.contact_name }}
              <span v-if="address.contact_phone">({{ address.contact_phone }})</span>
            </span>
          </div>
        </SelectItem>
      </SelectContent>
    </Select>

    <!-- Customer Selection (optional) -->
    <Select
      v-if="$slots.customerSelection"
      :model-value="customerId?.toString()"
      @update:modelValue="$emit('customer-change', $event ? parseInt($event) : null)"
      :disabled="disabled"
    >
      <SelectTrigger>
        <SelectValue placeholder="Select customer first" />
      </SelectTrigger>
      <SelectContent>
        <SelectItem
          v-for="customer in customers"
          :key="customer.id"
          :value="customer.id.toString()"
        >
          {{ customer.name }}
        </SelectItem>
      </SelectContent>
    </Select>
  </div>
</template>
