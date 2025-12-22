<script setup lang="ts">
import { Button } from '@/components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { computed, ref, watch } from 'vue'
import { MapPin, Users, Package } from 'lucide-vue-next'

interface Customer {
  id: number
  name: string
  phone?: string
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

interface DeliveryNote {
  id: number
  docname?: string
  customer_id: number
  address_id: number
  total_items?: number
}

interface DropoffStop {
  id?: number
  customer_id: number
  customer: Customer
  address_id: number
  address: Address
  delivery_note_id?: number
  delivery_note?: DeliveryNote
  items: Array<{
    item_id: number
    item_name: string
    qty: number
  }>
}

interface Props {
  isOpen: boolean
  dropoffStops: DropoffStop[]
  availableCustomers: Customer[]
  availableAddresses: Address[]
  shipmentId?: number
}

interface Emits {
  (e: 'update:isOpen', value: boolean): void
  (e: 'select-pickup-location', data: {
    customer_id: number
    address_id: number
    type: 'existing' | 'manual'
    copy_items_from?: number[]
  }): void
}

const props = defineProps<Props>()
const emit = defineEmits<Emits>()

// Form state
const selectedCustomerId = ref<number | null>(null)
const selectedAddressId = ref<number | null>(null)
const selectedDropoffs = ref<number[]>([])
const pickupType = ref<'existing' | 'manual'>('existing')

// Computed properties
const filteredAddresses = computed(() => {
  if (!selectedCustomerId.value) return []
  return props.availableAddresses.filter(addr => addr.customer_id === selectedCustomerId.value)
})

const availableDropoffsForCopy = computed(() => {
  return props.dropoffStops.filter(dropoff => 
    selectedDropoffs.value.includes(dropoff.id || 0)
  )
})

const totalItemsToCopy = computed(() => {
  return availableDropoffsForCopy.value.reduce((total, dropoff) => {
    return total + dropoff.items.reduce((sum, item) => sum + item.qty, 0)
  }, 0)
})

// Methods
const resetForm = () => {
  selectedCustomerId.value = null
  selectedAddressId.value = null
  selectedDropoffs.value = []
  pickupType.value = 'existing'
}

const handleSubmit = () => {
  if (!selectedCustomerId.value || !selectedAddressId.value) {
    return
  }

  emit('select-pickup-location', {
    customer_id: selectedCustomerId.value,
    address_id: selectedAddressId.value,
    type: pickupType.value,
    copy_items_from: selectedDropoffs.value.length > 0 ? selectedDropoffs.value : undefined
  })

  resetForm()
  emit('update:isOpen', false)
}

const handleCancel = () => {
  resetForm()
  emit('update:isOpen', false)
}

// Watch for dialog open/close
watch(() => props.isOpen, (newValue) => {
  if (!newValue) {
    resetForm()
  }
})
</script>

<template>
  <Dialog :open="isOpen" @update:open="emit('update:isOpen', $event)">
    <DialogContent class="max-w-2xl max-h-[80vh] overflow-y-auto">
      <DialogHeader>
        <DialogTitle class="flex items-center gap-2">
          <MapPin class="h-5 w-5" />
          Select Pickup Location
        </DialogTitle>
        <DialogDescription>
          Choose where to pickup items for this shipment. You can select an existing location or create a manual pickup.
        </DialogDescription>
      </DialogHeader>

      <div class="space-y-6">
        <!-- Pickup Type Selection -->
        <div class="space-y-3">
          <Label>Pickup Type</Label>
          <div class="grid grid-cols-2 gap-4">
            <Button
              type="button"
              variant="outline"
              :class="{ 'ring-2 ring-primary': pickupType === 'existing' }"
              @click="pickupType = 'existing'"
              class="h-auto p-4 flex flex-col items-start gap-2"
            >
              <Users class="h-6 w-6" />
              <div class="text-left">
                <div class="font-medium">Existing Location</div>
                <div class="text-sm text-muted-foreground">Use existing customer address</div>
              </div>
            </Button>

            <Button
              type="button"
              variant="outline"
              :class="{ 'ring-2 ring-primary': pickupType === 'manual' }"
              @click="pickupType = 'manual'"
              class="h-auto p-4 flex flex-col items-start gap-2"
            >
              <Package class="h-6 w-6" />
              <div class="text-left">
                <div class="font-medium">Manual Pickup</div>
                <div class="text-sm text-muted-foreground">Create custom pickup location</div>
              </div>
            </Button>
          </div>
        </div>

        <!-- Existing Location Selection -->
        <div v-if="pickupType === 'existing'" class="space-y-4">
          <!-- Customer Selection -->
          <div class="space-y-2">
            <Label>Customer</Label>
            <Select v-model="selectedCustomerId">
              <SelectTrigger>
                <SelectValue placeholder="Select customer for pickup" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="customer in availableCustomers"
                  :key="customer.id"
                  :value="customer.id.toString()"
                >
                  {{ customer.name }}
                  <span v-if="customer.phone" class="text-muted-foreground">({{ customer.phone }})</span>
                </SelectItem>
              </SelectContent>
            </Select>
          </div>

          <!-- Address Selection -->
          <div v-if="selectedCustomerId" class="space-y-2">
            <Label>Pickup Address</Label>
            <Select v-model="selectedAddressId">
              <SelectTrigger>
                <SelectValue placeholder="Select pickup address" />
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
          </div>
        </div>

        <!-- Manual Pickup Form -->
        <div v-if="pickupType === 'manual'" class="space-y-4">
          <div class="text-sm text-muted-foreground">
            Manual pickup will create a new stop with custom details. You'll need to enter customer and address information manually.
          </div>
        </div>

        <!-- Copy Items from Drop-offs -->
        <div v-if="dropoffStops.length > 0 && pickupType === 'existing'" class="space-y-4">
          <Label>Copy Items from Drop-offs (Optional)</Label>
          <div class="text-sm text-muted-foreground mb-3">
            Select drop-off locations to automatically copy their items to the pickup location.
          </div>
          
          <div class="space-y-2 max-h-40 overflow-y-auto border rounded-lg p-3">
            <div
              v-for="dropoff in dropoffStops"
              :key="dropoff.id"
              class="flex items-center justify-between p-2 rounded hover:bg-muted"
            >
              <div class="flex items-center gap-3">
                <input
                  type="checkbox"
                  :id="`dropoff-${dropoff.id}`"
                  v-model="selectedDropoffs"
                  :value="dropoff.id"
                  class="rounded"
                />
                <div>
                  <div class="font-medium">{{ dropoff.customer.name }}</div>
                  <div class="text-sm text-muted-foreground">
                    {{ dropoff.address.title }} - {{ dropoff.items.length }} items
                  </div>
                </div>
              </div>
              <div class="text-sm font-medium">
                {{ dropoff.items.reduce((sum, item) => sum + item.qty, 0) }} items
              </div>
            </div>
          </div>

          <div v-if="selectedDropoffs.length > 0" class="text-sm text-muted-foreground">
            Will copy {{ totalItemsToCopy }} items from {{ selectedDropoffs.length }} drop-off location(s)
          </div>
        </div>
      </div>

      <DialogFooter>
        <Button type="button" variant="outline" @click="handleCancel">
          Cancel
        </Button>
        <Button 
          type="button" 
          @click="handleSubmit"
          :disabled="
            (pickupType === 'existing' && (!selectedCustomerId || !selectedAddressId)) ||
            (pickupType === 'manual' && !shipmentId)
          "
        >
          <MapPin class="h-4 w-4 mr-2" />
          Select Pickup Location
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
