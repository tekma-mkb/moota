<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import AppLayout from '@/layouts/AppLayout.vue'
import { index as indexShipments, edit as editShipment, updateStatus as updateShipmentStatus, updateStopStatus } from '@/routes/shipments'
import { Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { ArrowLeft, Edit, MapPin, Package, User, Phone, Calendar, PackageOpen, CheckCircle, XCircle, Clock } from 'lucide-vue-next'

import type { BreadcrumbItem } from '@/types'

interface ShipmentStop {
  id: number
  sequence: number
  type: 'pickup' | 'drop-off'
  status: string
  customer_id: number
  customer: {
    id: number
    name: string
    phone?: string
  }
  address_id: number
  address: {
    id: number
    title: string
    type: string
    address: string
    contact_name?: string
    contact_phone?: string
  }
  delivery_note_id?: number
  delivery_note?: {
    id: number
    docname?: string
  }
  responsible_name: string
  responsible_phone: string
  notes: string
  items: Array<{
    id: number
    item_id: number
    item: {
      id: number
      name: string
      weight: number
      dimension?: string
    }
    qty: number
    weight: number
    dimension: number
  }>
}

interface Shipment {
  id: number
  awb: string
  status: string
  shipping_date: string
  total_items: number
  total_weight: number
  total_dimension?: Record<string, number>
  notes?: string
  stops: ShipmentStop[]
  created_by?: {
    id: number
    name: string
  }
  created_at: string
  updated_at: string
}

const page = usePage<any>()

const shipment = computed(() => page.props.shipment)
const statusOptions = computed(() => page.props.statusOptions || {})
const stopStatusOptions = computed(() => page.props.stopStatusOptions || {})

const loading = ref(false)

const getStatusIcon = (status: string) => {
  switch (status) {
    case 'completed':
      return CheckCircle
    case 'cancelled':
      return XCircle
    case 'in_progress':
      return Clock
    default:
      return Package
  }
}

const getStatusColor = (status: string) => {
  switch (status) {
    case 'completed':
      return 'green'
    case 'cancelled':
      return 'red'
    case 'in_progress':
      return 'blue'
    default:
      return 'gray'
  }
}

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatWeight = (weight: number) => {
  return `${weight.toFixed(3)} kg`
}

const formatDimensions = (dimensions?: Record<string, number>) => {
  if (!dimensions || Object.keys(dimensions).length === 0) return 'N/A'
  return Object.entries(dimensions)
    .map(([key, value]) => `${key}: ${value}`)
    .join(', ')
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Shipments',
    href: indexShipments().url,
  },
  {
    title: shipment.value.awb,
    href: '#',
  },
]

const updateShipmentStatusHandler = async (newStatus: string) => {
  loading.value = true
  try {
    await updateShipmentStatus(shipment.value.id).patch({
      status: newStatus
    })
    // Inertia will handle redirect
  } catch (error) {
    console.error('Failed to update shipment status:', error)
  } finally {
    loading.value = false
  }
}

const updateStopStatusHandler = async (stopId: number, newStatus: string) => {
  loading.value = true
  try {
    await updateStopStatus({ shipment: shipment.value.id, stop: stopId }).patch({
      status: newStatus
    })
    // Inertia will handle redirect
  } catch (error) {
    console.error('Failed to update stop status:', error)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head :title="`Shipment ${shipment.awb}`" />

    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
          <Link :href="indexShipments().url" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
            <ArrowLeft class="h-4 w-4 inline mr-1" />
            Back to shipments
          </Link>
          <HeadingSmall
            :title="`Shipment ${shipment.awb}`"
            :description="`Created on ${formatDate(shipment.created_at)}`"
          />
        </div>
        <div class="flex items-center gap-2">
          <Link :href="editShipment(shipment.id).url">
            <Button variant="outline" size="sm">
              <Edit class="h-4 w-4 mr-2" />
              Edit
            </Button>
          </Link>
        </div>
      </div>

      <!-- Shipment Overview -->
      <Card>
        <CardHeader>
          <div class="flex items-center justify-between">
            <div>
              <CardTitle class="flex items-center gap-2">
                <PackageOpen class="h-5 w-5" />
                {{ shipment.awb }}
              </CardTitle>
              <CardDescription>
                {{ formatDate(shipment.shipping_date) }}
              </CardDescription>
            </div>
            <StatusBadge
              :label="shipment.status.replace('_', ' ')"
              :color="getStatusColor(shipment.status)"
            />
          </div>
        </CardHeader>
        <CardContent>
          <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-2">
              <div class="text-sm font-medium text-muted-foreground">Total Items</div>
              <div class="text-2xl font-bold">{{ shipment.total_items }}</div>
            </div>
            <div class="space-y-2">
              <div class="text-sm font-medium text-muted-foreground">Total Weight</div>
              <div class="text-2xl font-bold">{{ formatWeight(shipment.total_weight) }}</div>
            </div>
            <div class="space-y-2">
              <div class="text-sm font-medium text-muted-foreground">Total Stops</div>
              <div class="text-2xl font-bold">{{ shipment.stops.length }}</div>
            </div>
            <div class="space-y-2">
              <div class="text-sm font-medium text-muted-foreground">Status</div>
              <div>
                <StatusBadge
                  :label="shipment.status.replace('_', ' ')"
                  :color="getStatusColor(shipment.status)"
                />
              </div>
            </div>
          </div>

          <div v-if="shipment.notes" class="mt-6">
            <div class="text-sm font-medium text-muted-foreground mb-2">Notes</div>
            <p class="text-sm">{{ shipment.notes }}</p>
          </div>
        </CardContent>
      </Card>

      <!-- Stops Timeline -->
      <Card>
        <CardHeader>
          <CardTitle>Stops Timeline</CardTitle>
          <CardDescription>
            Pickup and drop-off locations with their current status
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div class="space-y-6">
            <div
              v-for="(stop, index) in shipment.stops"
              :key="stop.id"
              class="flex gap-4"
            >
              <!-- Timeline Line -->
              <div class="flex flex-col items-center">
                <div class="w-8 h-8 rounded-full border-2 border-primary bg-primary text-primary-foreground flex items-center justify-center text-sm font-medium">
                  {{ stop.sequence }}
                </div>
                <div v-if="index < shipment.stops.length - 1" class="w-0.5 h-16 bg-border mt-2"></div>
              </div>

              <!-- Stop Content -->
              <div class="flex-1 space-y-4 pb-8">
                <!-- Stop Header -->
                <div class="flex items-start justify-between">
                  <div class="space-y-1">
                    <div class="flex items-center gap-2">
                      <MapPin class="h-4 w-4" />
                      <span class="font-medium">
                        {{ stop.type === 'pickup' ? 'Pickup' : 'Drop-off' }}
                      </span>
                      <StatusBadge
                        :label="stop.status.replace('_', ' ')"
                        :color="getStatusColor(stop.status)"
                        size="sm"
                      />
                    </div>
                    <div class="text-sm text-muted-foreground">
                      {{ stop.customer.name }} - {{ stop.address.title }}
                    </div>
                  </div>
                  
                  <!-- Stop Status Update -->
                  <div class="flex items-center gap-2">
                    <select
                      v-model="stop.status"
                      @change="updateStopStatusHandler(stop.id, ($event.target as HTMLSelectElement).value)"
                      :disabled="loading"
                      class="text-xs border border-border rounded px-2 py-1"
                    >
                      <option
                        v-for="(label, value) in stopStatusOptions"
                        :key="value"
                        :value="value"
                      >
                        {{ label }}
                      </option>
                    </select>
                  </div>
                </div>

                <!-- Address Details -->
                <Card class="bg-muted/30">
                  <CardContent class="p-4">
                    <div class="space-y-3">
                      <div class="grid gap-4 md:grid-cols-2">
                        <div>
                          <div class="text-sm font-medium text-muted-foreground">Address</div>
                          <div class="text-sm">{{ stop.address.address }}</div>
                        </div>
                        <div>
                          <div class="text-sm font-medium text-muted-foreground">Contact Person</div>
                          <div class="text-sm">
                            <div>{{ stop.responsible_name }}</div>
                            <div v-if="stop.responsible_phone" class="text-muted-foreground">
                              {{ stop.responsible_phone }}
                            </div>
                          </div>
                        </div>
                      </div>

                      <div v-if="stop.delivery_note" class="flex items-center gap-2 text-sm">
                        <Package class="h-4 w-4" />
                        <span>Delivery Note: {{ stop.delivery_note.docname || `DN-${stop.delivery_note.id}` }}</span>
                      </div>

                      <div v-if="stop.notes" class="text-sm">
                        <div class="font-medium text-muted-foreground">Notes:</div>
                        {{ stop.notes }}
                      </div>
                    </div>
                  </CardContent>
                </Card>

                <!-- Items at this Stop -->
                <div v-if="stop.items && stop.items.length > 0">
                  <div class="text-sm font-medium text-muted-foreground mb-2">
                    Items ({{ stop.items.length }})
                  </div>
                  <div class="space-y-2">
                    <div
                      v-for="item in stop.items"
                      :key="item.id"
                      class="flex items-center justify-between p-2 border border-border rounded"
                    >
                      <div class="flex items-center gap-3">
                        <Package class="h-4 w-4 text-muted-foreground" />
                        <div>
                          <div class="font-medium">{{ item.item.name }}</div>
                          <div class="text-sm text-muted-foreground">
                            {{ formatWeight(item.weight) }} • Qty: {{ item.qty }}
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Dimensions Summary -->
      <Card v-if="shipment.total_dimension">
        <CardHeader>
          <CardTitle>Total Dimensions</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="text-sm">
            {{ formatDimensions(shipment.total_dimension) }}
          </div>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>
