<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AppPageProps, BreadcrumbItem } from '@/types';
import type { Customer, Address, Item, ShipmentStop } from '@/types/shipment';

const page = usePage<AppPageProps<{
  shipment: {
    id: number;
    awb: string;
    status: string;
    shipping_date: string;
    notes: string | null;
    shipment_stops: ShipmentStop[];
  };
  customers: Customer[];
  addresses: Address[];
  items: Item[];
  statuses: string[];
}>>();

const shipment = computed(() => page.props.shipment);
const customers = computed(() => page.props.customers);
const addresses = computed(() => page.props.addresses);
const items = computed(() => page.props.items);
const statuses = computed(() => page.props.statuses);

const form = useForm({
  awb: shipment.value.awb,
  status: shipment.value.status,
  shipping_date: shipment.value.shipping_date,
  notes: shipment.value.notes || '',
  stops: shipment.value.shipment_stops.map(stop => ({
    id: stop.id,
    customer_id: stop.customer_id,
    address_id: stop.address_id,
    delivery_note_id: stop.delivery_note_id || null,
    contact_person: stop.contact_person || '',
    contact_phone: stop.contact_phone || '',
    sequence: stop.sequence,
    type: stop.type,
    status: stop.status || 'pending',
    stop_notes: stop.stop_notes || '',
    items: stop.items?.map(item => ({
      id: item.id,
      item_id: item.item_id,
      qty: item.qty,
      action: item.action,
      status: item.status || 'pending',
      item_notes: item.item_notes || '',
    })) || []
  }))
});

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Shipments', href: '/shipments' },
  { title: shipment.value.awb, href: `/shipments/${shipment.value.id}` },
  { title: 'Edit', href: `/shipments/${shipment.value.id}/edit` },
];

const submit = () => {
  form.put(`/shipments/${shipment.value.id}`, {
    onFinish: () => {
      // Handle completion
    },
  });
};

const addStop = () => {
  const nextSequence = form.stops.length + 1;
  form.stops.push({
    customer_id: null as number | null,
    address_id: null as number | null,
    delivery_note_id: null as number | null,
    contact_person: '',
    contact_phone: '',
    sequence: nextSequence,
    type: 'drop-off',
    status: 'pending',
    stop_notes: '',
    items: [
      {
        item_id: null,
        qty: 1,
        action: 'dropoff',
        status: 'pending',
        item_notes: '',
      }
    ]
  });
};

const removeStop = (index: number) => {
  if (form.stops.length > 1) {
    form.stops.splice(index, 1);
    // Update sequences
    form.stops.forEach((stop, idx) => {
      stop.sequence = idx + 1;
    });
  }
};

const addItem = (stopIndex: number) => {
  form.stops[stopIndex].items.push({
    item_id: null,
    qty: 1,
    action: form.stops[stopIndex].type === 'pickup' ? 'pickup' : 'dropoff',
    status: 'pending',
    item_notes: '',
  });
};

const removeItem = (stopIndex: number, itemIndex: number) => {
  if (form.stops[stopIndex].items.length > 1) {
    form.stops[stopIndex].items.splice(itemIndex, 1);
  }
};

const getFilteredAddresses = (customerId: number | null) => {
  if (!customerId) return [];
  return addresses.value.filter(addr => addr.customer_id === customerId);
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head :title="`Edit Shipment ${shipment.awb}`" />

    <div class="space-y-6 px-6 py-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">Edit Shipment</h1>
          <p class="text-muted-foreground">Update shipment details and stops</p>
        </div>
        <Link :href="`/shipments/${shipment.id}`">
          <Button variant="outline">Cancel</Button>
        </Link>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <!-- Shipment Details -->
        <div class="rounded-lg border p-6">
          <h2 class="mb-4 text-lg font-semibold">Shipment Details</h2>

          <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-2">
              <Label for="awb">AWB (Air Waybill)</Label>
              <Input
                id="awb"
                v-model="form.awb"
                placeholder="AWB Number"
                class="bg-muted"
              />
            </div>

            <div class="space-y-2">
              <Label for="status">Status</Label>
              <Select v-model="form.status">
                <SelectTrigger>
                  <SelectValue placeholder="Select status" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem v-for="status in statuses" :key="status" :value="status">
                    {{ status }}
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div class="space-y-2">
              <Label for="shipping_date">Shipping Date</Label>
              <Input
                id="shipping_date"
                v-model="form.shipping_date"
                type="date"
                required
              />
            </div>

            <div class="space-y-2 md:col-span-2">
              <Label for="notes">Notes</Label>
              <Textarea
                id="notes"
                v-model="form.notes"
                placeholder="Additional notes..."
                rows="3"
              />
            </div>
          </div>
        </div>

        <!-- Stops -->
        <div class="space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Stops</h2>
            <Button type="button" variant="outline" @click="addStop">
              + Add Stop
            </Button>
          </div>

          <div
            v-for="(stop, stopIndex) in form.stops"
            :key="stopIndex"
            class="rounded-lg border p-6"
          >
            <div class="mb-4 flex items-center justify-between">
              <h3 class="font-semibold">
                Stop {{ stopIndex + 1 }} - {{ stop.type === 'pickup' ? 'Pickup' : 'Drop-off' }}
              </h3>
              <Button
                v-if="form.stops.length > 1"
                type="button"
                variant="destructive"
                size="sm"
                @click="removeStop(stopIndex)"
              >
                Remove Stop
              </Button>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-customer`">Customer</Label>
                <Select v-model="stop.customer_id">
                  <SelectTrigger :id="`stop-${stopIndex}-customer`">
                    <SelectValue placeholder="Select customer" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem v-for="customer in customers" :key="customer.id" :value="customer.id">
                      {{ customer.name }}
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-address`">Address</Label>
                <Select v-model="stop.address_id" :disabled="!stop.customer_id">
                  <SelectTrigger :id="`stop-${stopIndex}-address`">
                    <SelectValue placeholder="Select address" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem
                      v-for="address in getFilteredAddresses(stop.customer_id)"
                      :key="address.id"
                      :value="address.id"
                    >
                      {{ address.title }}
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <div class="space-y-2 md:col-span-2">
                <Label :for="`stop-${stopIndex}-notes`">Stop Notes</Label>
                <Textarea
                  :id="`stop-${stopIndex}-notes`"
                  v-model="stop.stop_notes"
                  placeholder="Notes for this stop..."
                  rows="2"
                />
              </div>
            </div>

            <!-- Items -->
            <div class="mt-6 space-y-4">
              <div class="flex items-center justify-between">
                <h4 class="font-medium">Items</h4>
                <Button type="button" variant="outline" size="sm" @click="addItem(stopIndex)">
                  + Add Item
                </Button>
              </div>

              <div
                v-for="(item, itemIndex) in stop.items"
                :key="itemIndex"
                class="grid gap-4 rounded-lg border p-4 md:grid-cols-4"
              >
                <div class="space-y-2">
                  <Label :for="`stop-${stopIndex}-item-${itemIndex}-item`">Item</Label>
                  <Select v-model="item.item_id">
                    <SelectTrigger :id="`stop-${stopIndex}-item-${itemIndex}-item`">
                      <SelectValue placeholder="Select item" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem v-for="i in items" :key="i.id" :value="i.id">
                        {{ i.name }}
                      </SelectItem>
                    </SelectContent>
                  </Select>
                </div>

                <div class="space-y-2">
                  <Label :for="`stop-${stopIndex}-item-${itemIndex}-qty`">Quantity</Label>
                  <Input
                    :id="`stop-${stopIndex}-item-${itemIndex}-qty`"
                    v-model.number="item.qty"
                    type="number"
                    min="1"
                  />
                </div>

                <div class="space-y-2">
                  <Label :for="`stop-${stopIndex}-item-${itemIndex}-action`">Action</Label>
                  <Select v-model="item.action">
                    <SelectTrigger :id="`stop-${stopIndex}-item-${itemIndex}-action`">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="pickup">Pickup</SelectItem>
                      <SelectItem value="dropoff">Dropoff</SelectItem>
                      <SelectItem value="transfer">Transfer</SelectItem>
                    </SelectContent>
                  </Select>
                </div>

                <div class="flex items-end">
                  <Button
                    v-if="stop.items.length > 1"
                    type="button"
                    variant="destructive"
                    size="sm"
                    @click="removeItem(stopIndex, itemIndex)"
                  >
                    Remove
                  </Button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-4">
          <Link :href="`/shipments/${shipment.id}`">
            <Button type="button" variant="outline">Cancel</Button>
          </Link>
          <Button type="submit" :disabled="form.processing">
            {{ form.processing ? 'Updating...' : 'Update Shipment' }}
          </Button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>