<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'
import { GripVertical, Trash2 } from 'lucide-vue-next'
import { computed } from 'vue'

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

interface DeliveryNote {
  id: number
  docname?: string
  customer_id: number
  customer: Customer
  address_id: number
  address: Address
}

interface ShipmentStopItem {
  id?: number
  item_id: number | null
  qty: number
  weight: number
  dimension: number
}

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
  items?: ShipmentStopItem[]
}

interface Props {
  stop: ShipmentStop
  index: number
  customers: Customer[]
  addresses: Address[]
  deliveryNotes: DeliveryNote[]
  stopStatusOptions: Record<string, string>
  isDragging?: boolean
  canRemove?: boolean
}

interface Emits {
  (e: 'update:stop', value: ShipmentStop): void
  (e: 'remove', index: number): void
  (e: 'customer-change', index: number, customerId: number | null): void
  (e: 'address-change', index: number, addressId: number | null): void
  (e: 'delivery-note-change', index: number, deliveryNoteId: number | null): void
  (e: 'type-change', index: number, type: string): void
}

const props = withDefaults(defineProps<Props>(), {
  isDragging: false,
  canRemove: true
})

const emit = defineEmits<Emits>()

const filteredAddresses = computed(() => {
  if (!props.stop.customer_id) return []
  return props.addresses.filter(addr => addr.customer_id === props.stop.customer_id)
})

const availableDeliveryNotes = computed(() => {
  if (!props.stop.customer_id) return []
  return props.deliveryNotes.filter(dn => dn.customer_id === props.stop.customer_id)
})

const onCustomerChange = (customerId: number | null) => {
  emit('customer-change', props.index, customerId)
}

const onAddressChange = (addressId: number | null) => {
  emit('address-change', props.index, addressId)
}

const onDeliveryNoteChange = (deliveryNoteId: number | null) => {
  emit('delivery-note-change', props.index, deliveryNoteId)
}

const onStopTypeChange = (type: string) => {
  emit('type-change', props.index, type)
}

const onRemove = () => {
  emit('remove', props.index)
}
</script>

<template>
  <div 
    class="p-4 border border-border rounded-lg space-y-4 transition-opacity"
    :class="{ 'opacity-50': isDragging }"
  >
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
        @click="onRemove"
        :disabled="!canRemove"
      >
        <Trash2 class="h-4 w-4" />
      </Button>
    </div>

    <!-- Stop Type -->
    <div class="grid gap-2">
      <Label>Stop Type</Label>
      <Select
        :model-value="stop.type"
        @update:modelValue="onStopTypeChange($event)"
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
        @update:modelValue="$emit('update:stop', { ...stop, status: $event })"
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
        @update:modelValue="onDeliveryNoteChange($event ? parseInt($event.toString()) : null)"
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
        @update:modelValue="onCustomerChange($event ? parseInt($event.toString()) : null)"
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
        @update:modelValue="onAddressChange($event ? parseInt($event.toString()) : null)"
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
          :model-value="stop.responsible_name"
          @update:modelValue="$emit('update:stop', { ...stop, responsible_name: $event })"
          placeholder="Responsible person name"
        />
      </div>
      <div class="grid gap-2">
        <Label>Responsible Phone</Label>
        <Input
          :model-value="stop.responsible_phone"
          @update:modelValue="$emit('update:stop', { ...stop, responsible_phone: $event })"
          placeholder="Responsible person phone"
        />
      </div>
    </div>

    <!-- Notes -->
    <div class="grid gap-2">
      <Label>Stop Notes</Label>
      <Textarea
        :model-value="stop.notes"
        @update:modelValue="$emit('update:stop', { ...stop, notes: $event })"
        placeholder="Enter stop notes"
        rows="2"
      />
    </div>
  </div>
</template>
