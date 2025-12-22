<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue'
import InputError from '@/components/InputError.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'
import AppLayout from '@/layouts/AppLayout.vue'
import { index as indexShipments, store as storeShipment } from '@/routes/shipments'
import { Form, Head, Link, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { Plus, Trash2, Package, MapPin, User, Phone } from 'lucide-vue-next'

import type { BreadcrumbItem } from '@/types'

// Types
interface ShipmentStop {
  id?: string
  customer_id: number | null
  address_id: number | null
  delivery_note_id: number | null
  responsible_name: string
  responsible_phone: string
  sequence: number
  type: 'pickup' | 'drop-off'
  status: string
  notes: string
}

interface ShipmentStopItem {
  id?: string
  item_id: number | null
  qty: number
  weight: number
  dimension: number
}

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
  contact_name?: string
  contact_phone?: string
  address: string
}

interface Item {
  id: number
  name: string
  weight: number
  dimension: number
}

interface DeliveryNote {
  id: number
  docname?: string
  customer_id: number
  customer: Customer
  address_id: number
  address: Address
  items: Array<{
    item_id: number
    item: Item
    qty: number
  }>
}

const page = usePage<any>()

const customers = computed(() => page.props.customers || [])
const addresses = computed(() => page.props.addresses || [])
const items = computed(() => page.props.items || [])
const deliveryNotes = computed(() => page.props.delivery_notes || [])
const statusOptions = computed(() => page.props.statusOptions || {})

// Form data
const shipmentData = ref({
  awb: '',
  shipping_date: new Date().toISOString().split('T')[0],
  notes: ''
})

const stops = ref<ShipmentStop[]>([
  {
    id: 'stop-1',
    customer_id: null,
    address_id: null,
    delivery_note_id: null,
    responsible_name: '',
    responsible_phone: '',
    sequence: 1,
    type: 'pickup',
    status: 'pending',
    notes: ''
  }
])

// Computed properties
const filteredAddresses = computed(() => {
  if (!stops.value[0]?.customer_id) return []
  return addresses.value.filter(addr => addr.customer_id === stops.value[0].customer_id)
})

const availableDeliveryNotes = computed(() => {
  if (!stops.value[0]?.customer_id) return []
  return deliveryNotes.value.filter(dn => dn.customer_id === stops.value[0].customer_id)
})

const getCustomerName = (customerId: number | null) => {
  if (!customerId) return ''
  const customer = customers.value.find(c => c.id === customerId)
  return customer ? customer.name : ''
}

const getAddressDetails = (addressId: number | null) => {
  if (!addressId) return null
  return addresses.value.find(a => a.id === addressId)
}

const getDeliveryNoteDetails = (deliveryNoteId: number | null) => {
  if (!deliveryNoteId) return null
  return deliveryNotes.value.find(dn => dn.id === deliveryNoteId)
}

// Functions
const addStop = () => {
  const newSequence = Math.max(...stops.value.map(s => s.sequence), 0) + 1
  const newStop: ShipmentStop = {
    id: `stop-${Date.now()}`,
    customer_id: null,
    address_id: null,
    delivery_note_id: null,
    responsible_name: '',
    responsible_phone: '',
    sequence: newSequence,
    type: 'drop-off',
    status: 'pending',
    notes: ''
  }
  stops.value.push(newStop)
}

const removeStop = (index: number) => {
  if (stops.value.length > 1) {
    stops.value.splice(index, 1)
    // Recalculate sequences
    stops.value.forEach((stop, idx) => {
      stop.sequence = idx + 1
    })
  }
}

const onCustomerChange = (stopIndex: number, customerId: number | null) => {
  const stop = stops.value[stopIndex]
  stop.customer_id = customerId
  stop.address_id = null
  stop.delivery_note_id = null
  
  // Update responsible person from customer if no address contact
  if (customerId) {
    const customer = customers.value.find(c => c.id === customerId)
    if (customer) {
      stop.responsible_name = customer.phone ? customer.name : stop.responsible_name
      stop.responsible_phone = customer.phone || stop.responsible_phone
    }
  }
}

const onAddressChange = (stopIndex: number, addressId: number | null) => {
  const stop = stops.value[stopIndex]
  stop.address_id = addressId
  
  // Update responsible person from address contact
  if (addressId) {
    const address = addresses.value.find(a => a.id === addressId)
    if (address) {
      stop.responsible_name = address.contact_name || stop.responsible_name
      stop.responsible_phone = address.contact_phone || stop.responsible_phone
    }
  }
}

const onDeliveryNoteChange = (stopIndex: number, deliveryNoteId: number | null) => {
  const stop = stops.value[stopIndex]
  stop.delivery_note_id = deliveryNoteId
  
  // Auto-fill address and responsible person from delivery note
  if (deliveryNoteId) {
    const deliveryNote = deliveryNotes.value.find(dn => dn.id === deliveryNoteId)
    if (deliveryNote) {
      stop.customer_id = deliveryNote.customer_id
      stop.address_id = deliveryNote.address_id
      const address = deliveryNote.address
      stop.responsible_name = address.contact_name || deliveryNote.customer.name
      stop.responsible_phone = address.contact_phone || deliveryNote.customer.phone
    }
  }
}

const onStopTypeChange = (stopIndex: number, type: string) => {
  const stop = stops.value[stopIndex]
  stop.type = type as 'pickup' | 'drop-off'
}

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Shipments',
    href: indexShipments().url,
  },
  {
    title: 'Create shipment',
    href: '#',
  },
]
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head title="Create Shipment" />

    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <HeadingSmall
          title="Create Shipment"
          description="Create a new multi-stop shipment with pickups and drop-offs"
        />

        <Link :href="indexShipments().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
          Back to shipments
        </Link>
      </div>

      <Form
        v-bind="storeShipment.form()"
        class="space-y-6"
        v-slot="{ errors, processing }"
      >
        <!-- Shipment Details -->
        <div class="space-y-4 p-6 bg-card rounded-lg border">
          <h3 class="text-lg font-medium">Shipment Details</h3>
          
          <div class="grid gap-4 md:grid-cols-2">
            <div class="grid gap-2">
              <Label for="awb">AWB Number</Label>
              <Input
                id="awb"
                name="awb"
                v-model="shipmentData.awb"
                placeholder="Enter AWB number"
                required
              />
              <InputError :message="errors.awb" />
            </div>

            <div class="grid gap-2">
              <Label for="shipping_date">Shipping Date</Label>
              <Input
                id="shipping_date"
                name="shipping_date"
                v-model="shipmentData.shipping_date"
                type="date"
                required
              />
              <InputError :message="errors.shipping_date" />
            </div>

            <div class="grid gap-2 md:col-span-2">
              <Label for="notes">Notes</Label>
              <Textarea
                id="notes"
                name="notes"
                v-model="shipmentData.notes"
                placeholder="Enter shipment notes"
                rows="3"
              />
              <InputError :message="errors.notes" />
            </div>
          </div>
        </div>

        <!-- Stops Section -->
        <div class="space-y-4 p-6 bg-card rounded-lg border">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-medium">Stops</h3>
            <Button
              type="button"
              variant="outline"
              size="sm"
              @click="addStop"
              class="flex items-center gap-2"
            >
              <Plus class="h-4 w-4" />
              Add Stop
            </Button>
          </div>

          <div class="space-y-4">
            <div
              v-for="(stop, index) in stops"
              :key="stop.id || index"
              class="p-4 border border-border rounded-lg space-y-4"
            >
              <!-- Hidden inputs for form submission -->
              <input type="hidden" :name="`stops[${index}][customer_id]`" :value="stop.customer_id || ''" />
              <input type="hidden" :name="`stops[${index}][address_id]`" :value="stop.address_id || ''" />
              <input type="hidden" :name="`stops[${index}][delivery_note_id]`" :value="stop.delivery_note_id || ''" />
              <input type="hidden" :name="`stops[${index}][responsible_name]`" :value="stop.responsible_name || ''" />
              <input type="hidden" :name="`stops[${index}][responsible_phone]`" :value="stop.responsible_phone || ''" />
              <input type="hidden" :name="`stops[${index}][sequence]`" :value="stop.sequence" />
              <input type="hidden" :name="`stops[${index}][type]`" :value="stop.type" />
              <input type="hidden" :name="`stops[${index}][status]`" :value="stop.status" />
              <input type="hidden" :name="`stops[${index}][notes]`" :value="stop.notes" />

              <!-- Stop Header -->
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="font-medium">Stop {{ stop.sequence }}</span>
                  <StatusBadge
                    :label="stop.type === 'pickup' ? 'Pickup' : 'Drop-off'"
                    :color="stop.type === 'pickup' ? 'blue' : 'green'"
                    size="sm"
                  />
                </div>
                <Button
                  type="button"
                  variant="ghost"
                  size="sm"
                  @click="removeStop(index)"
                  :disabled="stops.length === 1"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>

              <!-- Stop Type -->
              <div class="grid gap-2">
                <Label>Stop Type</Label>
                <Select
                  :model-value="stop.type"
                  @update:modelValue="onStopTypeChange(index, $event)"
                >
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="pickup">Pickup</SelectItem>
                    <SelectItem value="drop-off">Drop-off</SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <!-- Delivery Note Selection (only for drop-offs) -->
              <div v-if="stop.type === 'drop-off'" class="grid gap-2">
                <Label>Delivery Note (Optional)</Label>
                <Select
                  :model-value="stop.delivery_note_id?.toString()"
                  @update:modelValue="onDeliveryNoteChange(index, $event ? parseInt($event.toString()) : null)"
                >
                  <SelectTrigger>
                    <SelectValue placeholder="Select delivery note to auto-fill" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem
                      v-for="dn in availableDeliveryNotes"
                      :key="dn.id"
                      :value="dn.id.toString()"
                    >
                      {{ dn.docname || `DN-${dn.id}` }} - {{ dn.customer.name }}
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <!-- Customer Selection -->
              <div class="grid gap-2">
                <Label>Customer</Label>
                <Select
                  :model-value="stop.customer_id?.toString()"
                  @update:modelValue="onCustomerChange(index, $event ? parseInt($event.toString()) : null)"
                >
                  <SelectTrigger>
                    <SelectValue placeholder="Select customer" />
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

              <!-- Address Selection -->
              <div v-if="stop.customer_id" class="grid gap-2">
                <Label>Address</Label>
                <Select
                  :model-value="stop.address_id?.toString()"
                  @update:modelValue="onAddressChange(index, $event ? parseInt($event.toString()) : null)"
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
                      {{ address.title }} - {{ address.type }}
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <!-- Responsible Person -->
              <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-2">
                  <Label>Responsible Name</Label>
                  <Input
                    v-model="stop.responsible_name"
                    placeholder="Responsible person name"
                  />
                </div>
                <div class="grid gap-2">
                  <Label>Responsible Phone</Label>
                  <Input
                    v-model="stop.responsible_phone"
                    placeholder="Responsible person phone"
                  />
                </div>
              </div>

              <!-- Notes -->
              <div class="grid gap-2">
                <Label>Stop Notes</Label>
                <Textarea
                  v-model="stop.notes"
                  placeholder="Enter stop notes"
                  rows="2"
                />
              </div>
            </div>
          </div>

          <InputError :message="errors.stops" />
        </div>

        <!-- Submit Button -->
        <div class="flex items-center gap-4">
          <Button type="submit" :disabled="processing">
            Create Shipment
          </Button>
        </div>
      </Form>
    </div>
  </AppLayout>
</template>
