<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AutocompleteCombobox from '@/components/ui/autocomplete/AutocompleteCombobox.vue';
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
const items = computed(() => page.props.items);
const statuses = computed(() => page.props.statuses);

const form = useForm({
  awb: shipment.value.awb,
  shipping_date: shipment.value.shipping_date,
  notes: shipment.value.notes || '',
  origin_customer_id: shipment.value.shipment_stops.find(s => s.is_origin)?.customer_id || null,
  origin_address_id: shipment.value.shipment_stops.find(s => s.is_origin)?.address_id || null,
  origin_contact_person: shipment.value.shipment_stops.find(s => s.is_origin)?.contact_person || '',
  origin_contact_phone: shipment.value.shipment_stops.find(s => s.is_origin)?.contact_phone || '',
  stops: shipment.value.shipment_stops.filter(s => !s.is_origin).map(stop => ({
    id: stop.id,
    customer_id: stop.customer_id,
    address_id: stop.address_id,
    delivery_note_id: stop.delivery_note_id || null,
    contact_person: stop.contact_person || '',
    contact_phone: stop.contact_phone || '',
    sequence: stop.sequence,
    is_origin: false,
    status: stop.status || 'pending',
    stop_notes: stop.stop_notes || '',
    items: stop.items?.map(item => ({
      id: item.id,
      item_id: item.item_id,
      qty: item.qty,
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
  // Create a copy of the form data
  const formData = {
    awb: form.awb,
    status: shipment.value.status,
    shipping_date: form.shipping_date,
    notes: form.notes,
    stops: [
      // Add origin stop from the shipment details
      {
        id: shipment.value.shipment_stops.find(s => s.is_origin)?.id,
        customer_id: form.origin_customer_id,
        address_id: form.origin_address_id,
        delivery_note_id: null,
        contact_person: form.origin_contact_person,
        contact_phone: form.origin_contact_phone,
        sequence: 1,
        is_origin: true,
        status: 'pending',
        stop_notes: '',
        items: []
      },
      // Add destination stops
      ...form.stops.map((stop, index) => ({
        ...stop,
        sequence: index + 2
      }))
    ]
  };

  form.transform(() => formData).put(`/shipments/${shipment.value.id}`, {
    onFinish: () => {
      // Handle completion
    },
  });
};

const addDestination = () => {
  const nextSequence = form.stops.length + 1;
  form.stops.push({
    customer_id: null as number | null,
    address_id: null as number | null,
    delivery_note_id: null as number | null,
    contact_person: '',
    contact_phone: '',
    sequence: nextSequence,
    is_origin: false,
    status: 'pending',
    stop_notes: '',
    items: [
      {
        item_id: null,
        qty: 1,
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
    status: 'pending',
    item_notes: '',
  });
};

const removeItem = (stopIndex: number, itemIndex: number) => {
  if (form.stops[stopIndex].items.length > 1) {
    form.stops[stopIndex].items.splice(itemIndex, 1);
  }
};

const getAddressSearchUrl = (stopIndex: number) => {
  const customerId = form.stops[stopIndex].customer_id;
  return customerId ? `/addresses/search?customer_id=${customerId}` : '/addresses/search';
};

const handleCustomerChange = (stopIndex: number, customerId: number | null) => {
  form.stops[stopIndex].customer_id = customerId;
  form.stops[stopIndex].address_id = null;
};

const handleDeliveryNoteChange = async (stopIndex: number, deliveryNoteId: number | null) => {
  const stop = form.stops[stopIndex];
  stop.delivery_note_id = deliveryNoteId;

  if (deliveryNoteId) {
    try {
      const response = await fetch(`/delivery-notes/${deliveryNoteId}/shipment-data`);
      const data = await response.json();

      stop.customer_id = data.customer.id;
      stop.address_id = data.shipping_address.id;
      stop.contact_person = data.contact_person || '';
      stop.contact_phone = data.contact_phone || '';

      stop.items = data.items.map((item: any) => ({
        id: undefined,
        item_id: item.item_id,
        qty: item.qty,
        status: 'pending',
        item_notes: item.item_notes || '',
      }));
    } catch (error) {
      console.error('Failed to load delivery note data:', error);
    }
  } else {
    stop.customer_id = null;
    stop.address_id = null;
    stop.contact_person = '';
    stop.contact_phone = '';
    stop.items = [
      {
        item_id: null,
        qty: 1,
        status: 'pending',
        item_notes: '',
      }
    ];
  }
};

const getStopLabel = (stop: any) => {
  return stop.is_origin ? 'Origin (Pickup)' : `Destination ${stop.sequence}`;
};

const getOriginAddressSearchUrl = () => {
  const customerId = form.origin_customer_id;
  return customerId ? `/addresses/search?customer_id=${customerId}` : '/addresses/search';
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head :title="`Edit Shipment ${shipment.awb}`" />

    <div class="space-y-4 px-4 py-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold tracking-tight">Edit Shipment</h1>
          <p class="text-sm text-muted-foreground">Update shipment details and stops</p>
        </div>
        <Link :href="`/shipments/${shipment.id}`">
          <Button variant="outline" size="sm">Cancel</Button>
        </Link>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <!-- Shipment Details Card -->
        <div class="rounded-lg border">
          <div class="p-4 border-b">
            <h2 class="text-base font-semibold">Shipment Details</h2>
          </div>

          <div class="p-4">
            <div class="grid gap-4 md:grid-cols-2">
              <!-- Left Column - Shipment Details -->
              <div class="space-y-3">
                <h3 class="text-sm font-medium text-muted-foreground">Shipment Information</h3>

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
                  <Label for="shipping_date">Shipping Date</Label>
                  <Input
                    id="shipping_date"
                    v-model="form.shipping_date"
                    type="date"
                    required
                  />
                </div>

                <div class="space-y-2">
                  <Label for="notes">Notes</Label>
                  <Textarea
                    id="notes"
                    v-model="form.notes"
                    placeholder="Additional notes..."
                    rows="3"
                  />
                </div>
              </div>

              <!-- Right Column - Origin Information -->
              <div class="space-y-3 border-l pl-4">
                <h3 class="text-sm font-medium text-blue-700">Origin (Pickup)</h3>

                <div class="space-y-2">
                  <Label for="origin_customer">Customer</Label>
                  <AutocompleteCombobox
                    :model-value="form.origin_customer_id"
                    @update:model-value="form.origin_customer_id = $event; form.origin_address_id = null"
                    route="/customers/search"
                    label-field="name"
                    value-field="id"
                    placeholder="Search origin customer..."
                  />
                </div>

                <div class="space-y-2">
                  <Label for="origin_address">Address</Label>
                  <AutocompleteCombobox
                    :model-value="form.origin_address_id"
                    @update:model-value="form.origin_address_id = $event"
                    :route="getOriginAddressSearchUrl()"
                    label-field="title"
                    value-field="id"
                    placeholder="Search origin address..."
                    :disabled="!form.origin_customer_id"
                  />
                </div>

                <div class="space-y-2">
                  <Label for="origin_contact">Contact Person</Label>
                  <Input
                    id="origin_contact"
                    v-model="form.origin_contact_person"
                    placeholder="Contact person"
                  />
                </div>

                <div class="space-y-2">
                  <Label for="origin_phone">Contact Phone</Label>
                  <Input
                    id="origin_phone"
                    v-model="form.origin_contact_phone"
                    placeholder="Contact phone"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Destinations -->
        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold">Destinations</h2>
            <Button type="button" variant="outline" size="sm" @click="addDestination">
              + Add Destination
            </Button>
          </div>

          <!-- Destination Stops -->
          <div
            v-for="(stop, stopIndex) in form.stops.filter(s => !s.is_origin)"
            :key="stopIndex"
            class="rounded-lg border p-4"
          >
            <div class="mb-3 flex items-center justify-between">
              <h3 class="text-sm font-semibold">
                {{ getStopLabel(stop) }}
              </h3>
              <Button
                type="button"
                variant="destructive"
                size="sm"
                @click="removeStop(form.stops.indexOf(stop))"
              >
                Remove
              </Button>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-customer`">Customer</Label>
                <AutocompleteCombobox
                  :model-value="stop.customer_id"
                  @update:model-value="handleCustomerChange(form.stops.indexOf(stop), $event)"
                  route="/customers/search"
                  label-field="name"
                  value-field="id"
                  placeholder="Search customer..."
                  :disabled="stop.delivery_note_id !== null"
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-address`">Address</Label>
                <AutocompleteCombobox
                  :model-value="stop.address_id"
                  @update:model-value="stop.address_id = $event"
                  :route="getAddressSearchUrl(form.stops.indexOf(stop))"
                  label-field="title"
                  value-field="id"
                  placeholder="Search address..."
                  :disabled="!stop.customer_id || stop.delivery_note_id !== null"
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-delivery-note`">Delivery Note (Optional)</Label>
                <AutocompleteCombobox
                  :model-value="stop.delivery_note_id"
                  @update:model-value="handleDeliveryNoteChange(form.stops.indexOf(stop), $event)"
                  route="/delivery-notes/search"
                  label-field="name"
                  value-field="id"
                  placeholder="Search delivery note..."
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-contact`">Contact Person (Optional)</Label>
                <Input
                  :id="`stop-${stopIndex}-contact`"
                  v-model="stop.contact_person"
                  placeholder="Auto-filled from delivery note or customer"
                  :disabled="stop.delivery_note_id !== null"
                />
              </div>

              <div class="space-y-2">
                <Label :for="`stop-${stopIndex}-phone`">Contact Phone (Optional)</Label>
                <Input
                  :id="`stop-${stopIndex}-phone`"
                  v-model="stop.contact_phone"
                  placeholder="Auto-filled from delivery note or customer"
                  :disabled="stop.delivery_note_id !== null"
                />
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
            <div class="mt-4 space-y-3">
              <div class="flex items-center justify-between">
                <h4 class="text-sm font-medium">Items ({{ stop.items.length }})</h4>
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  @click="addItem(form.stops.indexOf(stop))"
                  :disabled="stop.delivery_note_id !== null"
                >
                  + Add Item
                </Button>
              </div>

              <!-- Items Table -->
              <div class="rounded-lg border overflow-hidden">
                <table class="w-full">
                  <thead class="bg-muted">
                    <tr>
                      <th class="px-3 py-2 text-left text-xs font-medium">No.</th>
                      <th class="px-3 py-2 text-left text-xs font-medium">Item Code</th>
                      <th class="px-3 py-2 text-left text-xs font-medium">Item Name</th>
                      <th class="px-3 py-2 text-left text-xs font-medium">Quantity</th>
                      <th class="px-3 py-2 text-left text-xs font-medium w-16"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(item, itemIndex) in stop.items"
                      :key="itemIndex"
                      class="border-t"
                    >
                      <td class="px-3 py-2 text-xs">{{ itemIndex + 1 }}</td>
                      <td class="px-3 py-2">
                        <Select v-model="item.item_id" :disabled="stop.delivery_note_id !== null">
                          <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select item" />
                          </SelectTrigger>
                          <SelectContent>
                            <SelectItem v-for="i in items" :key="i.id" :value="i.id">
                              {{ i.name }}
                            </SelectItem>
                          </SelectContent>
                        </Select>
                      </td>
                      <td class="px-3 py-2">
                        <Input
                          v-model.number="item.qty"
                          type="number"
                          min="1"
                          class="w-20 h-8 text-sm"
                          :disabled="stop.delivery_note_id !== null"
                        />
                      </td>
                      <td class="px-3 py-2">
                        <Button
                          v-if="stop.items.length > 1 && stop.delivery_note_id === null"
                          type="button"
                          variant="destructive"
                          size="sm"
                          @click="removeItem(form.stops.indexOf(stop), itemIndex)"
                        >
                          Remove
                        </Button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

            </div>
          </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
          <Link :href="`/shipments/${shipment.id}`">
            <Button type="button" variant="outline" size="sm">Cancel</Button>
          </Link>
          <Button type="submit" :disabled="form.processing" size="sm">
            {{ form.processing ? 'Updating...' : 'Update Shipment' }}
          </Button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>