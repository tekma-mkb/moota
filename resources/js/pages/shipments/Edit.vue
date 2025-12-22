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
import { index as indexShipments, show as showShipment, update as updateShipment } from '@/routes/shipments'
import { Form, Head, Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { ArrowLeft, Save, Plus, Trash2, Package, MapPin, User, Phone, GripVertical } from 'lucide-vue-next'
import draggable from 'vuedraggable'

import type { BreadcrumbItem } from '@/types'

// Types
interface ShipmentStop {
  id?: number
  customer_id: number | null
  address_id: number | null
  delivery_note_id: number | null
  responsible_name: string
  responsible_phone: string
  sequence: number
  type: 'pickup' | 'drop-off'
  status: string
  notes: string
  items?: Array<{
    id?: number
    item_id: number | null
    qty: number
    weight: number
    dimension: number
  }>
}

interface ShipmentStopItem {
  id?: number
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

const shipment = computed(() => page.props.shipment)
const customers = computed(() => page.props.customers || [])
const addresses = computed(() => page.props.addresses || [])
const items = computed(() => page.props.items || [])
const deliveryNotes = computed(() => page.props.deliveryNotes || [])
const statusOptions = computed(() => page.props.statusOptions || {})
const stopStatusOptions = computed(() => page.props.stopStatusOptions || {})

// Form data
const shipmentData = ref({
  awb: '',
  shipping_date: '',
  notes: '',
  status: ''
})

const stops = ref<ShipmentStop[]>([])
const drag = ref(false)

// Initialize form data
const initializeFormData = () => {
  shipmentData.value = {
    awb: shipment.value.awb,
    shipping_date: shipment.value.shipping_date,
    notes: shipment.value.notes || '',
    status: shipment.value.status
  }

  stops.value = shipment.value.stops.map((stop: any) => ({
    id: stop.id,
    customer_id: stop.customer_id,
    address_id: stop.address_id,
    delivery_note_id: stop.delivery_note_id,
    responsible_name: stop.responsible_name,
    responsible_phone: stop.responsible_phone,
    sequence: stop.sequence,
    type: stop.type,
    status: stop.status,
    notes: stop.notes,
    items: stop.items?.map((item: any) => ({
      id: item.id,
      item_id: item.item_id,
      qty: item.qty,
      weight: item.weight,
      dimension: item.dimension
    })) || []
  }))
}

// Computed properties
const filteredAddresses = computed(() => {
  return (stopIndex: number) => {
    const stop = stops.value[stopIndex]
    if (!stop?.customer_id) return []
    return addresses.value.filter((addr: Address) => addr.customer_id === stop.customer_id)
  }
})

const availableDeliveryNotes = computed(() => {
  return (stopIndex: number) => {
    const stop = stops.value[stopIndex]
    if (!stop?.customer_id) return []
    return deliveryNotes.value.filter((dn: DeliveryNote) => dn.customer_id === stop.customer_id)
  }
})

const getCustomerName = (customerId: number | null) => {
  if (!customerId) return ''
  const customer = customers.value.find((c: Customer) => c.id === customerId)
  return customer ? customer.name : ''
}

const getAddressDetails = (addressId: number | null) => {
  if (!addressId) return null
  return addresses.value.find((a: Address) => a.id === addressId)
}

const getDeliveryNoteDetails = (deliveryNoteId: number | null) => {
  if (!deliveryNoteId) return null
  return deliveryNotes.value.find((dn: DeliveryNote) => dn.id === deliveryNoteId)
}

// Drag and drop handlers
const onDragStart = () => {
  drag.value = true
}

const onDragEnd = () => {
  drag.value = false
  // Recalculate sequences after reorder
  stops.value.forEach((stop, index) => {
    stop.sequence = index + 1
  })
}

// Functions
const addStop = () => {
  const newSequence = Math.max(...stops.value.map(s => s.sequence), 0) + 1
  const newStop: ShipmentStop = {
    id: undefined,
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

const addItemToStop = (stopIndex: number) => {
  const stop = stops.value[stopIndex]
  if (!stop.items) {
    stop.items = []
  }
  stop.items.push({
    item_id: null,
    qty: 1,
    weight: 0,
    dimension: 0
  })
}

const removeItemFromStop = (stopIndex: number, itemIndex: number) => {
  const stop = stops.value[stopIndex]
  if (stop.items && stop.items.length > 1) {
    stop.items.splice(itemIndex, 1)
  }
}

const onCustomerChange = (stopIndex: number, customerId: number | null) => {
  const stop = stops.value[stopIndex]
  stop.customer_id = customerId
  stop.address_id = null
  stop.delivery_note_id = null
  
  // Update responsible person from customer if no address contact
  if (customerId) {
    const customer = customers.value.find((c: Customer) => c.id === customerId)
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
    const address = addresses.value.find((a: Address) => a.id === addressId)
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
    const deliveryNote = deliveryNotes.value.find((dn: DeliveryNote) => dn.id === deliveryNoteId)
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
    title: `Edit ${shipment.value.awb}`,
    href: '#',
  },
]

// Initialize on mount
initializeFormData()
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head :title="`Edit Shipment ${shipment.awb}`" />

    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <HeadingSmall
          :title="`Edit Shipment ${shipment.awb}`"
          description="Update shipment details and stops. Drag stops to reorder them."
        />

        <Link :href="showShipment(shipment.id).url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
          <ArrowLeft class="h-4 w-4 inline mr-1" />
          Back to shipment
        </Link>
      </div>

      <Form
        :action="updateShipment(shipment.id).url"
        method="POST"
        class="space-y-6"
        v-slot="{ errors, processing }"
      >
        <!-- Method spoof for PUT -->
        <input type="hidden" name="_method" value="PUT" />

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

            <div class="grid gap-2">
              <Label for="status">Status</Label>
              <Select name="status" v-model="shipmentData.status" required>
                <SelectTrigger>
                  <SelectValue placeholder="Select status" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem
                    v-for="(label, value) in statusOptions"
                    :key="value"
                    :value="value"
                  >
                    {{ label }}
                  </SelectItem>
                </SelectContent>
              </Select>
              <InputError :message="errors.status" />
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
            <div class="flex items-center gap-2">
              <h3 class="text-lg font-medium">Stops</h3>
              <span class="text-sm text-muted-foreground">(Drag to reorder)</span>
            </div>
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

          <draggable
            v-model="stops"
            item-key="id"
            @start="onDragStart"
            @end="onDragEnd"
            :class="{ 'opacity-50': drag }"
            class="space-y-4"
          >
            <template #item="{ element: stop, index }">
              <div class="p-4 border border-border rounded-lg space-y-4 bg-background">
                <!-- Hidden inputs for form submission -->
                <input v-if="stop.id" type="hidden" :name="`stops[${index}][id]`" :value="stop.id" />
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
                  <div class="flex items-center gap-3">
                    <GripVertical class="h-5 w-5 text-muted-foreground cursor-move" />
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

                <!-- Stop Status -->
                <div class="grid gap-2">
                  <Label>Stop Status</Label>
                  <Select
                    :model-value="stop.status"
                    @update:modelValue="stop.status = $event"
                  >
                    <SelectTrigger>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem
                        v-for="(label, value) in stopStatusOptions"
                        :key="value"
                        :value="value"
                      >
                        {{ label }}
                      </SelectItem>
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
                        v-for="dn in availableDeliveryNotes(index)"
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
                        v-for="address in filteredAddresses(index)"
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
            </template>
          </draggable>

          <InputError :message="errors.stops" />
        </div>

        <!-- Submit Button -->
        <div class="flex items-center gap-4">
          <Button type="submit" :disabled="processing">
            <Save class="h-4 w-4 mr-2" />
            Update Shipment
          </Button>
        </div>
      </Form>
    </div>
  </AppLayout>
</template>
